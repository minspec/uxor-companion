<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use Minspec\UXor\Config;
use Minspec\UXor\Console\Application;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use Minspec\UXor\ReferenceBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class KitSelectionTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/kit-selection-'.bin2hex(random_bytes(8));
        mkdir($this->root);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
    }

    public function testCliUsesWorkingDirectoryAndStillWorksOutsideAProject(): void
    {
        $cwd = getcwd();
        try {
            chdir($this->root);
            $command = new CommandTester((new Application())->find('catalog'));
            self::assertSame(0, $command->execute(['--format' => 'json']));
            file_put_contents('composer.json', '{"extra":{"uxor":{"kit-ref":"preview"}}}');
            $command = new CommandTester((new Application())->find('catalog'));
            self::assertSame(2, $command->execute(['--format' => 'json']));
            $result = json_decode($command->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame('preview', $result['data']['kit']['ref']);
        } finally {
            chdir($cwd);
        }
    }

    public static function selections(): iterable
    {
        $source = Config::DEFAULT_KIT_SOURCE;
        $ref = (new ReferenceBundle())->metadata()['ref'];
        $fork = 'https://example.test:8443/fork';
        yield 'default' => [[], $source.':'.$ref, null];
        yield 'matching pin' => [['kit-ref' => $ref], $source.':'.$ref, null];
        yield 'inline' => [['kit-source' => $source.':preview'], $source.':preview', 'ref_mismatch'];
        yield 'pin wins' => [['kit-source' => $source.':preview', 'kit-ref' => $ref], $source.':'.$ref, null];
        yield 'fork, same tag' => [['kit-source' => $fork, 'kit-ref' => $ref], $fork.':'.$ref, 'source_mismatch'];
        yield 'fork, no tag' => [['kit-source' => $fork], null, 'source_mismatch'];
        yield 'fork, different tag' => [['kit-source' => $fork, 'kit-ref' => 'other'], $fork.':other', 'source_and_ref_mismatch'];
    }

    #[DataProvider('selections')]
    public function testEveryInterfaceUsesTheApplicationKit(array $config, ?string $target, ?string $reason): void
    {
        $config['paths']['console'] = 'tools/custom console';
        file_put_contents($this->root.'/composer.json', json_encode(['extra' => ['uxor' => $config]], JSON_THROW_ON_ERROR));
        $operations = Operations::create();
        $mate = new Capabilities($operations, $this->root);
        $plan = ResponseEncoder::decode($mate->plan('kbd'))['untrusted_data'];
        $expected = null === $target ? null : "php 'tools/custom console' ux:install kbd --kit=".$target;
        $status = null === $reason ? 'completed' : 'incomplete';

        $catalog = ResponseEncoder::decode($mate->catalog('kbd'))['untrusted_data'];
        $component = ResponseEncoder::decode($mate->component('kbd'))['untrusted_data'];
        self::assertSame($status, $catalog['status']);
        self::assertSame($expected, array_column($catalog['data']['items'], null, 'name')['kbd']['install_command']);
        self::assertSame($expected, $component['data']['install_command']);
        $commands = array_filter($plan['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'ux:install kbd '));
        self::assertSame(null === $expected ? [] : [$expected], array_values($commands));

        foreach ([
            $catalog, $component, $plan,
            ResponseEncoder::decode($mate->catalogResource())['untrusted_data'],
            ResponseEncoder::decode($mate->readReference('INSTALL.md'))['untrusted_data'],
            ResponseEncoder::decode($mate->reference('INSTALL.md'))['untrusted_data'],
            ResponseEncoder::decode($mate->project())['untrusted_data'],
        ] as $result) {
            self::assertSame($status, $result['status']);
            self::assertSame($reason, $result['data']['kit_mismatch']['type'] ?? null);
            self::assertSame($plan['data']['kit'], $result['data']['kit']);
            self::assertSame(null === $reason, $result['data']['kit']['metadata_matches']);
            self::assertSame($result['reference']['uxor']['ref'], $result['data']['kit']['metadata_ref']);
        }

        $app = new Application($operations);
        foreach (['catalog' => ['--query' => 'kbd'], 'component' => ['name' => 'kbd'], 'reference' => ['path' => 'INSTALL.md'],
            'inspect' => [], 'plan' => ['recipes' => ['kbd']]] as $name => $args) {
            $command = new CommandTester($app->find($name));
            self::assertSame(null === $reason ? 0 : 2, $command->execute(['--project-root' => $this->root, '--format' => 'json'] + $args));
            $result = json_decode($command->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($plan['data']['kit'], $result['data']['kit']);
            if ('catalog' === $name) {
                self::assertSame($catalog, $result);
            }
        }
    }
}
