<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use Minspec\UXor\ReferenceBundle;
use Minspec\UXor\ReferenceSnapshot;
use Minspec\UXor\Tools\ReferenceGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

require_once dirname(__DIR__).'/tools/ReferenceGenerator.php';

final class SnapshotExportTest extends TestCase
{
    public function testExportRequiresAnExactCleanReleaseAndNeverOverwrites(): void
    {
        $fs = new Filesystem();
        $directory = sys_get_temp_dir().'/uxor-snapshot-'.bin2hex(random_bytes(8));
        $source = $directory.'/kit';
        $output = $directory.'/snapshot.json';
        try {
            foreach (ReferenceGenerator::GUIDES as $guide) {
                $fs->dumpFile($source.'/'.$guide, "# Fixture\n");
            }
            $fs->dumpFile($source.'/.gitignore', "/ignored\n");
            $fs->dumpFile($source.'/manifest.json', json_encode(['homepage' => ReferenceGenerator::REPOSITORY, 'license' => 'MIT'], JSON_THROW_ON_ERROR));
            $fs->dumpFile($source.'/docs/RECIPES.md', "## Basic\n| [`kbd`](../kbd/README.md) | Keyboard. |\n");
            $fs->dumpFile($source.'/kbd/README.md', "# Keyboard\n");
            $fs->dumpFile($source.'/kbd/manifest.json', '{"name":"Keyboard","type":"component"}');
            $git = static fn (string ...$args): string => trim((new Process([
                'git', '-c', 'core.hooksPath=/dev/null', '-c', 'user.name=Fixture', '-c', 'user.email=fixture@example.test', ...$args,
            ], $source))->mustRun()->getOutput());
            $git('init', '--object-format=sha1', '--quiet');
            $git('add', '.');
            $git('commit', '--quiet', '--no-gpg-sign', '-m', 'test: fixture release');
            $git('tag', '--no-sign', '-a', '1.2.3', '-m', 'Release');
            $commit = $git('rev-parse', 'HEAD');
            $export = static fn (string $target, string $sha, string $tag = '1.2.3'): Process => new Process([
                PHP_BINARY, dirname(__DIR__).'/tools/export-snapshot.php',
                '--source='.$source, '--ref='.$tag, '--commit='.$sha, '--output='.$target,
            ]);

            $valid = $export($output, $commit)->mustRun();
            $bytes = file_get_contents($output);
            self::assertStringStartsWith(hash('sha256', $bytes).'  ', $valid->getOutput());
            self::assertSame([
                'format' => 1,
                'commit' => $commit,
                'files' => (new ReferenceGenerator())->build($source, '1.2.3'),
            ], json_decode($bytes, true, flags: JSON_THROW_ON_ERROR));
            $config = ['kit_ref' => '1.2.3', 'snapshot_sha256' => hash('sha256', $bytes)];
            $snapshot = new ReferenceSnapshot(new ReferenceBundle(), $directory, $config, $output);
            self::assertSame($commit, $snapshot->provenance['commit']);
            self::assertSame(['.uxor/references/'.$config['snapshot_sha256'].'.json'], $snapshot->install('vendor'));
            $offline = new ReferenceSnapshot(new ReferenceBundle(), $directory, $config);
            self::assertSame(['kbd'], array_keys($offline->bundle->components()));
            self::assertSame("# Keyboard\n", $offline->bundle->document('kbd/README.md')['content']);

            self::assertNotSame(0, $export($output, $commit)->run());
            self::assertSame($bytes, file_get_contents($output));

            $new = $directory.'/other.json';
            self::assertNotSame(0, $export($new, str_repeat('0', 40))->run());
            self::assertNotSame(0, $export($new, $commit, '1.2.4')->run());
            foreach (['ignored', 'untracked', 'README.md'] as $name) {
                $fs->dumpFile($source.'/'.$name, 'local data');
                $dirty = $export($new, $commit);
                self::assertNotSame(0, $dirty->run());
                self::assertStringContainsString('clean release checkout', $dirty->getErrorOutput());
                $fs->remove($source.'/'.$name);
            }
            self::assertFileDoesNotExist($new);
        } finally {
            $fs->remove($directory);
        }
    }
}
