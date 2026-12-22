<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use Minspec\UXor\Console\Application;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class DoctorDiagnosticsTest extends TestCase
{
    private string $root;
    private Filesystem $fs;
    private Operations $operations;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/uxor-static-'.bin2hex(random_bytes(8));
        $this->fs = new Filesystem();
        $this->operations = Operations::create();
        $this->configure();
        foreach (['bin/console', 'importmap.php'] as $file) {
            $this->fs->dumpFile($this->root.'/'.$file, '<?php file_put_contents(__DIR__."/executed", "ran");');
        }
        $this->fs->dumpFile($this->root.'/assets/controllers.json', '{}');
        $this->fs->dumpFile($this->root.'/assets/stimulus_bootstrap.js', '');
        $this->fs->dumpFile($this->root.'/assets/styles/app.css', '@import "./uxor.css";');
        $this->fs->dumpFile($this->root.'/assets/styles/uxor.css', '/* private customization */');
    }

    protected function tearDown(): void
    {
        $this->fs->remove($this->root);
    }

    public function testStaticGateMatchesMateAndPreservesRuntimeChecklistAndLocalFiles(): void
    {
        $report = $this->diagnose(0);
        self::assertSame('completed', $report['status']);
        self::assertSame('pass', $report['static_status']);
        self::assertGreaterThan(0, $report['counts']['pass']);
        self::assertSame([], $report['unknown_counts']);
        self::assertSame([], $report['findings']);
        self::assertSame(['theme'], $report['runtime_pending']);
        self::assertSame(['assets/styles/uxor.css'], $report['local_differences']);
        self::assertStringNotContainsString('private customization', json_encode($report, JSON_THROW_ON_ERROR));

        $full = $this->operations->run('doctor', ['project_root' => $this->root, 'all_installed' => true]);
        self::assertSame('incomplete', $full['status']);
        self::assertSame('pass', $full['data']['static_status']);
        self::assertSame(['runtime_pending' => 1], $full['data']['unknown_counts']);
        self::assertSame('/* private customization */', file_get_contents($this->root.'/assets/styles/uxor.css'));
        self::assertFileDoesNotExist($this->root.'/executed');
        self::assertFileDoesNotExist($this->root.'/bin/executed');
    }

    public function testStaticFailureIsActionableAndDoesNotIncludePassingRows(): void
    {
        $this->fs->dumpFile($this->root.'/assets/styles/app.css', '/* @import "./uxor.css"; */');
        $data = $this->diagnose(2);
        self::assertSame('fail', $data['static_status']);
        self::assertSame(['component_stylesheet_import'], array_column($data['findings'], 'check'));
        self::assertSame(1, $data['counts']['fail']);
        self::assertSame('assets/styles/app.css', $data['findings'][0]['evidence']['file']);

        $command = new CommandTester((new Application($this->operations))->find('doctor'));
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--static-only' => true, '--component' => 'theme']));
        self::assertStringContainsString('FAIL component_stylesheet_import uxor.css', $command->getDisplay());
        self::assertStringContainsString('DIFFERS assets/styles/uxor.css', $command->getDisplay());
        self::assertStringContainsString('Runtime unverified for theme', $command->getDisplay());
    }

    public function testEmptySelectionMismatchedReferenceAndUnverifiedFilesCannotPass(): void
    {
        $this->configure(['kit-ref' => '1.2.3']);
        $mismatch = $this->diagnose(2);
        self::assertSame('incomplete', $mismatch['static_status']);
        self::assertSame([], $mismatch['local_differences']);
        self::assertNotNull($mismatch['kit_mismatch']);

        $this->configure();
        $this->fs->dumpFile($this->root.'/assets/styles/uxor.css', str_repeat('x', 256 * 1024 + 1));
        $large = $this->diagnose(2);
        self::assertSame('incomplete', $large['static_status']);
        self::assertSame('manual_review', $large['findings'][0]['unknown_reason']);
        self::assertSame([], $large['local_differences']);

        $this->fs->remove($this->root.'/assets/styles/uxor.css');
        $empty = $this->diagnose(2);
        self::assertSame('incomplete', $empty['static_status']);
        self::assertSame(['not_applicable' => 1], $empty['unknown_counts']);
        self::assertSame([], $empty['runtime_pending']);
    }

    public function testPlanWithholdsOnlyTargetsThatTouchPartialCopies(): void
    {
        $path = 'assets/controllers/uxor_change_cue_controller.js';
        $this->fs->dumpFile($this->root.'/'.$path, 'local controller');
        $this->fs->remove($this->root.'/assets/styles/uxor.css');
        $result = $this->operations->run('plan', ['project_root' => $this->root, 'recipes' => ['modal', 'theme']]);
        self::assertSame('incomplete', $result['status']);
        $files = $result['data']['files_for_review']['turbo'];
        self::assertSame([$path], $files['present']);
        self::assertSame([$path], $files['different']);
        self::assertSame([$path], $result['data']['local_differences']);
        self::assertContains('assets/controllers/uxor_ephemeral_controller.js', $files['missing']);
        $commands = implode("\n", $result['data']['commands']);
        self::assertStringNotContainsString('ux:install modal ', $commands);
        self::assertStringContainsString('ux:install theme ', $commands);
        self::assertSame('local controller', file_get_contents($this->root.'/'.$path));
    }

    private function configure(array $config = []): void
    {
        $this->fs->dumpFile($this->root.'/composer.json', json_encode([
            'require' => [
                'symfony/asset-mapper' => '^8.2', 'symfony/framework-bundle' => '^8.2', 'symfony/twig-bundle' => '^8.2',
                'symfony/stimulus-bundle' => '^3.9', 'symfony/ux-twig-component' => '^3.9', 'symfony/ux-turbo' => '^3.9',
            ],
            'extra' => ['uxor' => $config],
        ], JSON_THROW_ON_ERROR));
    }

    private function diagnose(int $exit): array
    {
        $command = new CommandTester((new Application($this->operations))->find('doctor'));
        self::assertSame($exit, $command->execute([
            '--project-root' => $this->root, '--all-installed' => true, '--static-only' => true, '--format' => 'json',
        ]), $command->getDisplay());
        $cli = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        $mate = new Capabilities($this->operations, $this->root);
        self::assertSame($cli, ResponseEncoder::decode($mate->doctor(allInstalled: true, staticOnly: true))['untrusted_data']);

        return $cli['data'];
    }
}
