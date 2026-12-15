<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use Minspec\UXor\Console\Application;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use Minspec\UXor\ReferenceBundle;
use Minspec\UXor\Tools\ReferenceGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

require_once dirname(__DIR__).'/tools/ReferenceGenerator.php';

final class SnapshotTest extends TestCase
{
    private string $root;
    private array $artifact;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/uxor-snapshot-'.bin2hex(random_bytes(8));
        $fs = new Filesystem();
        $fs->mkdir($this->root.'/app');
        $files = [
            'manifest.json' => json_encode(['name' => 'Fixture', 'homepage' => ReferenceGenerator::REPOSITORY, 'license' => 'MIT'], JSON_THROW_ON_ERROR),
            'docs/RECIPES.md' => "## Basic components\n\n| [`button`](../button/README.md) | Snapshot button. |\n",
            'button/manifest.json' => '{"name":"Button","type":"component","dependencies":{"composer":["example/fixture:^1.0"]}}',
            'button/templates/Button.html.twig' => "<button>Fixture</button>\n",
            'button/README.md' => "# Snapshot button\n",
        ] + array_fill_keys(ReferenceGenerator::GUIDES, "Fixture\n");
        foreach ($files as $path => $bytes) {
            $fs->dumpFile($this->root.'/source/'.$path, $bytes);
        }
        $this->artifact = [
            'format' => 1,
            'commit' => str_repeat('a', 40),
            'files' => (new ReferenceGenerator())->build($this->root.'/source', '1.4.1'),
        ];
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
    }

    private function pin(array $settings = []): string
    {
        $bytes = json_encode($this->artifact, JSON_THROW_ON_ERROR);
        file_put_contents($this->root.'/artifact.json', $bytes);
        $config = $settings + ['kit-ref' => '1.4.1', 'snapshot-sha256' => hash('sha256', $bytes)];
        file_put_contents($this->root.'/app/composer.json', json_encode(['extra' => ['uxor' => $config]], JSON_THROW_ON_ERROR));

        return $config['snapshot-sha256'];
    }

    private function cli(string $name, array $args = [], int $exit = 0): array
    {
        $tester = new CommandTester((new Application())->find($name));
        $status = $tester->execute(['--project-root' => $this->root.'/app', '--format' => 'json'] + $args);
        $result = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($exit, $status, $result['summary']);

        return $result;
    }

    private function import(int $exit = 0): array
    {
        return $this->cli('snapshot:import', ['file' => $this->root.'/artifact.json'], $exit);
    }

    public function testEachInterfaceUsesThePinnedArtifactOfflineUntilThePinIsRemoved(): void
    {
        $digest = $this->pin();
        $cache = '.uxor/references/'.$digest.'.json';
        $mate = new Capabilities(Operations::create(), $this->root.'/app');
        $bundledRef = (new ReferenceBundle())->metadata()['ref'];
        $owned = $this->root.'/app/templates/Button.html.twig';
        (new Filesystem())->dumpFile($owned, 'Customized button');
        self::assertSame('failed', $this->cli('catalog', exit: 1)['status']);
        self::assertSame('failed', ResponseEncoder::decode($mate->catalogResource())['untrusted_data']['status']);
        self::assertFileDoesNotExist($this->root.'/app/.uxor');
        $workflow = $mate->workflowResource('customer-management');
        self::assertSame('completed', $workflow['status']);

        self::assertSame([$cache], $this->import()['changes']);
        self::assertSame([], $this->import()['changes']);
        self::assertSame('Customized button', file_get_contents($owned));
        unlink($this->root.'/artifact.json');
        self::assertSame($workflow, $mate->workflowResource('customer-management'));
        $plan = ResponseEncoder::decode($mate->plan('button'))['untrusted_data'];
        self::assertSame(['example/fixture:^1.0'], $plan['data']['dependencies']['composer_required']);
        self::assertSame("# Snapshot button\n", ResponseEncoder::decode($mate->nestedReference('button', 'README.md'))['untrusted_data']['data']['content']);
        self::assertSame('Snapshot button.', ResponseEncoder::decode($mate->catalog())['untrusted_data']['data']['items'][0]['summary']);
        foreach ([
            'catalog' => [[], ResponseEncoder::decode($mate->catalogResource())['untrusted_data']],
            'component' => [['name' => 'button'], ResponseEncoder::decode($mate->component('button'))['untrusted_data']],
            'reference' => [['path' => 'button/README.md'], ResponseEncoder::decode($mate->readReference('button/README.md'))['untrusted_data']],
            'inspect' => [[], ResponseEncoder::decode($mate->project())['untrusted_data']],
            'plan' => [['recipes' => ['button']], $plan],
            'doctor' => [['--component' => 'button'], ResponseEncoder::decode($mate->doctor('button'))['untrusted_data']],
        ] as $command => [$args, $result]) {
            self::assertSame($result, $this->cli($command, $args, 'doctor' === $command ? 2 : 0));
            self::assertSame('1.4.1', $result['reference']['uxor']['ref']);
            self::assertSame($this->artifact['commit'], $result['reference']['snapshot']['commit']);
            self::assertSame($digest, $result['reference']['snapshot']['sha256']);
            self::assertSame($bundledRef, $result['data']['kit']['bundled_ref']);
            self::assertTrue($result['data']['kit']['metadata_matches']);
            self::assertSame([], $result['changes']);
        }

        file_put_contents($this->root.'/app/'.$cache, 'damaged');
        self::assertSame('failed', ResponseEncoder::decode($mate->catalog())['untrusted_data']['status']);
        file_put_contents($this->root.'/app/composer.json', '{}');
        $reference = ResponseEncoder::decode($mate->catalog())['untrusted_data']['reference'];
        self::assertSame($bundledRef, $reference['uxor']['ref']);
        self::assertArrayNotHasKey('snapshot', $reference);
    }

    public static function invalidImports(): iterable
    {
        yield 'wrong digest' => [['snapshot-sha256' => str_repeat('b', 64)]];
        yield 'other source' => [['kit-source' => 'https://example.test/fork']];
        yield 'other release' => [['kit-ref' => '1.4.2']];
        yield 'different repository in artifact' => [[], 'repository'];
        yield 'damaged document' => [[], 'document'];
        yield 'unknown schema' => [[], 'schema'];
        yield 'unknown artifact format' => [[], 'format'];
        yield 'missing commit' => [[], 'commit'];
    }

    #[DataProvider('invalidImports')]
    public function testInvalidImportPreservesPreviousSnapshot(array $settings, string $damage = ''): void
    {
        $digest = $this->pin();
        $this->import();
        $cache = $this->root.'/app/.uxor/references/';
        if ('document' === $damage) {
            $this->artifact['files']['docs/button/README.md'] = 'damaged';
        } elseif (in_array($damage, ['schema', 'repository'], true)) {
            $index = json_decode($this->artifact['files']['index.json'], true, flags: JSON_THROW_ON_ERROR);
            if ('schema' === $damage) {
                $index['schema_version'] = 999;
            } else {
                $index['source']['repository'] = 'https://example.test/fork';
            }
            $this->artifact['files']['index.json'] = json_encode($index, JSON_THROW_ON_ERROR);
        } elseif ('format' === $damage) {
            $this->artifact['format'] = 999;
        } elseif ('commit' === $damage) {
            unset($this->artifact['commit']);
        }
        $this->pin($settings);
        $failed = $this->import(1);
        self::assertSame('failed', $failed['status']);
        self::assertSame([], $failed['changes']);
        self::assertSame(['.', '..', $digest.'.json'], scandir($cache));
        self::assertSame($digest, hash_file('sha256', $cache.$digest.'.json'));
    }

    public function testSymlinkedCacheDirectoryIsRejectedForReadsAndWrites(): void
    {
        $digest = $this->pin();
        mkdir($this->root.'/app/.uxor');
        mkdir($this->root.'/elsewhere');
        symlink($this->root.'/elsewhere', $this->root.'/app/.uxor/references');
        self::assertSame('failed', $this->import(1)['status']);
        $file = $this->root.'/elsewhere/'.$digest.'.json';
        self::assertFileDoesNotExist($file);
        copy($this->root.'/artifact.json', $file);
        self::assertSame('failed', $this->cli('catalog', exit: 1)['status']);
    }

    public function testImportLeavesACustomVendorDirectoryUntouched(): void
    {
        $this->pin();
        $path = $this->root.'/app/composer.json';
        $composer = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $composer['config']['vendor-dir'] = '.uxor';
        file_put_contents($path, json_encode($composer, JSON_THROW_ON_ERROR));
        self::assertSame('failed', $this->import(1)['status']);
        self::assertDirectoryDoesNotExist($this->root.'/app/.uxor');
    }
}
