<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Minspec\UXor\ComponentWiring;
use Minspec\UXor\Console\Application;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use Minspec\UXor\ProjectInspector;
use Minspec\UXor\ReferenceBundle;

final class ComponentWiringTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/uxor-wiring-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/assets/styles', 0777, true);
        mkdir($this->root.'/assets/controllers', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode(['require' => ['symfony/asset-mapper' => '^8.2']], JSON_THROW_ON_ERROR));
        file_put_contents($this->root.'/importmap.php', "<?php return [];\n");
        file_put_contents($this->root.'/assets/styles/app.css', '/* @import "./uxor-editor.css"; */');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
    }

    public function testEditorReportsMissingWiringThenRecognizesDocumentedStaticSetup(): void
    {
        $component = (new ReferenceBundle())->component('editor');
        $findings = $this->findings($component);
        self::assertSame('fail', $this->findingStatus($findings, 'component_importmap', '@tiptap/core'));
        self::assertSame('fail', $this->findingStatus($findings, 'component_controller_file', 'assets/controllers/uxor_editor_controller.js'));
        self::assertSame('fail', $this->findingStatus($findings, 'component_template_file', 'templates/components/Editor.html.twig'));
        self::assertSame('fail', $this->findingStatus($findings, 'component_template_file', 'templates/form/uxor_editor_widget.html.twig'));
        self::assertSame('fail', $this->findingStatus($findings, 'component_stylesheet_import', 'uxor-editor.css'));
        self::assertSame('fail', $this->findingStatus($findings, 'component_php_class', 'src/UXor/Editor/EditorType.php'));

        $map = array_fill_keys($component['manifest']['dependencies']['importmap'], ['version' => 'example']);
        file_put_contents($this->root.'/importmap.php', '<?php return '.var_export($map, true).';');
        file_put_contents($this->root.'/assets/styles/app.css', '@import "./uxor.css"; @import "./uxor-editor.css";');
        file_put_contents($this->root.'/assets/styles/uxor-editor.css', '.editor { color: inherit; }');
        file_put_contents($this->root.'/assets/controllers/uxor_editor_controller.js', 'export default class Editor {}');
        foreach ($component['files'] as $relative) {
            if (str_ends_with($relative, '.twig') || str_starts_with($relative, 'src/')) {
                $full = $this->root.'/'.$relative;
                if (!is_dir(dirname($full))) {
                    mkdir(dirname($full), 0777, true);
                }
                file_put_contents($full, str_ends_with($relative, '.php') ? "<?php\n" : "{# fixture #}\n");
            }
        }

        $findings = $this->findings($component);
        self::assertSame([], array_values(array_filter($findings, static fn (array $finding): bool => 'fail' === $finding['status'])));
        self::assertSame('pass', $this->findingStatus($findings, 'component_importmap', '@tiptap/core'));
        self::assertSame('pass', $this->findingStatus($findings, 'component_template_file', 'templates/components/Editor.html.twig'));
        self::assertSame('pass', $this->findingStatus($findings, 'component_stylesheet_import', 'uxor-editor.css'));
        self::assertSame('pass', $this->findingStatus($findings, 'component_php_class', 'src/UXor/Editor/EditorType.php'));
        self::assertSame('unknown', $this->findingStatus($findings, 'component_runtime_verification', 'editor'));
    }

    public function testConfiguredCustomAssetPathsAreUsedWithoutCollisions(): void
    {
        mkdir($this->root.'/ui/controllers', 0777, true);
        mkdir($this->root.'/ui/styles', 0777, true);
        file_put_contents($this->root.'/composer.json', json_encode([
            'require' => ['symfony/asset-mapper' => '^8.2'],
            'extra' => [
                'uxor' => [
                    'paths' => [
                        'importmap' => 'ui/importmap.php',
                        'controllers-dir' => 'ui/controllers',
                        'styles-dir' => 'ui/styles',
                        'app-stylesheet' => 'ui/styles/main.css',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        $component = (new ReferenceBundle())->component('editor');
        $map = array_fill_keys($component['manifest']['dependencies']['importmap'], ['version' => 'example']);
        file_put_contents($this->root.'/ui/importmap.php', '<?php return '.var_export($map, true).';');
        file_put_contents($this->root.'/ui/styles/main.css', '@import "./uxor-editor.css";');
        file_put_contents($this->root.'/ui/styles/uxor-editor.css', '.editor { color: inherit; }');
        file_put_contents($this->root.'/ui/controllers/uxor_editor_controller.js', 'export default class Editor {}');
        foreach ($component['files'] as $relative) {
            if (str_ends_with($relative, '.twig') || str_starts_with($relative, 'src/')) {
                $full = $this->root.'/'.$relative;
                if (!is_dir(dirname($full))) {
                    mkdir(dirname($full), 0777, true);
                }
                file_put_contents($full, str_ends_with($relative, '.php') ? "<?php\n" : "{# fixture #}\n");
            }
        }

        $findings = $this->findings($component);
        self::assertSame([], array_values(array_filter($findings, static fn (array $finding): bool => 'fail' === $finding['status'])));
        self::assertSame('pass', $this->findingStatus($findings, 'component_controller_file', 'ui/controllers/uxor_editor_controller.js'));
    }

    public function testDropzoneDetectsDisabledControllerAndConflictingDefaultStylesheet(): void
    {
        $component = (new ReferenceBundle())->component('dropzone');
        $config = ['controllers' => ['@symfony/ux-dropzone' => ['dropzone' => ['enabled' => false,
            'autoimport' => ['@symfony/ux-dropzone/dist/style.min.css' => true]]]]];
        file_put_contents($this->root.'/assets/controllers.json', json_encode($config, JSON_THROW_ON_ERROR));
        $findings = $this->findings($component);
        self::assertSame('fail', $this->findingStatus($findings, 'component_controller_enabled', '@symfony/ux-dropzone/dropzone'));
        self::assertSame('fail', $this->findingStatus($findings, 'component_default_stylesheet_disabled', '@symfony/ux-dropzone/dist/style.min.css'));
        $config['controllers']['@symfony/ux-dropzone']['dropzone']['enabled'] = true;
        $config['controllers']['@symfony/ux-dropzone']['dropzone']['autoimport']['@symfony/ux-dropzone/dist/style.min.css'] = false;
        file_put_contents($this->root.'/assets/controllers.json', json_encode($config, JSON_THROW_ON_ERROR));
        $findings = $this->findings($component);
        self::assertSame('pass', $this->findingStatus($findings, 'component_controller_enabled', '@symfony/ux-dropzone/dropzone'));
        self::assertSame('pass', $this->findingStatus($findings, 'component_default_stylesheet_disabled', '@symfony/ux-dropzone/dist/style.min.css'));
    }

    public function testCustomAssetLayoutRemainsUnknownAndPhpImportmapIsNeverExecuted(): void
    {
        file_put_contents($this->root.'/importmap.php', '<?php file_put_contents(__DIR__."/executed", "yes"); return []; // "@tiptap/core" => []');
        $component = (new ReferenceBundle())->component('editor');
        $findings = $this->findings($component);
        self::assertSame('fail', $this->findingStatus($findings, 'component_importmap', '@tiptap/core'));
        self::assertFileDoesNotExist($this->root.'/executed');
        $custom = $this->findings($component, 'custom');
        self::assertSame(['unknown'], array_values(array_unique(array_column($custom, 'status'))));
        $command = new CommandTester((new Application())->find('doctor'));
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--component' => 'editor',
            '--asset-profile' => 'custom', '--format' => 'json']));
        $result = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('editor', $result['data']['selected_component']);
        self::assertSame('custom', $result['data']['asset_profile']);
    }

    public function testDoctorAllInstalledDetectsAndChecksInstalledRecipes(): void
    {
        mkdir($this->root.'/templates/components', 0777, true);
        file_put_contents($this->root.'/templates/components/ConfirmDialog.html.twig', '<dialog></dialog>');
        file_put_contents($this->root.'/assets/controllers/uxor_confirm_dialog_controller.js', 'export default class {}');

        $command = new CommandTester((new Application())->find('doctor'));
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $result = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('confirm-dialog', $result['data']['detected_components']);
        self::assertSame('heuristic-file-presence', $result['data']['detection']);
        self::assertSame('pass', $this->findingStatus($result['data']['findings'], 'component_controller_file', 'assets/controllers/uxor_confirm_dialog_controller.js'));
    }

    public function testDoctorReportsRuntimeChecksAlongsideStaticResults(): void
    {
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->root.'/composer.json', json_encode(['require' => [
            'symfony/asset-mapper' => '^8.2', 'symfony/twig-bundle' => '^8.2', 'symfony/framework-bundle' => '^8.2',
            'symfony/ux-twig-component' => '^3.9', 'symfony/ux-turbo' => '^3.9', 'symfony/stimulus-bundle' => '^3.9',
            'symfony/ux-icons' => '^3.9', 'tales-from-a-dev/twig-tailwind-extra' => '^1.3.0',
            'twig/extra-bundle' => '^3.0', 'twig/html-extra' => '^3.24.0',
        ]], JSON_THROW_ON_ERROR));
        foreach (['bin/console', 'assets/stimulus_bootstrap.js', 'assets/controllers.json', 'assets/styles/uxor.css'] as $path) {
            $filesystem->dumpFile($this->root.'/'.$path, '');
        }
        $filesystem->dumpFile($this->root.'/assets/styles/app.css', '@import "./uxor.css";');

        $operations = Operations::create();
        $command = new CommandTester((new Application($operations))->find('doctor'));
        $mate = new Capabilities($operations, $this->root);
        $diagnose = function (string $component, string $profile = 'auto') use ($command, $mate): array {
            self::assertSame(2, $command->execute(['--project-root' => $this->root, '--component' => $component,
                '--asset-profile' => $profile, '--format' => 'json']));
            $result = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
            self::assertSame($result, ResponseEncoder::decode($mate->doctor($component, $profile))['untrusted_data']);
            self::assertSame($result['data']['counts']['unknown'], array_sum($result['data']['unknown_counts']));

            return $result['data'];
        };

        $theme = $diagnose('theme');
        self::assertSame(['runtime_pending' => 1], $theme['unknown_counts']);
        self::assertSame(0, $theme['counts']['fail'] ?? 0);
        $bundle = new ReferenceBundle();
        foreach (['accordion', 'attributes'] as $recipe) {
            foreach ($bundle->component($recipe)['files'] as $path) {
                $filesystem->dumpFile($this->root.'/'.$path, '// Static fixture');
            }
        }
        $wired = $diagnose('accordion');
        self::assertSame(['runtime_pending' => 1], $wired['unknown_counts']);
        self::assertSame(0, $wired['counts']['fail'] ?? 0);

        unlink($this->root.'/assets/controllers/uxor_accordion_controller.js');
        $broken = $diagnose('accordion');
        self::assertSame(1, $broken['counts']['fail']);
        self::assertSame(['runtime_pending' => 1], $broken['unknown_counts']);
        self::assertStringContainsString('1 failed', $broken['summary']);
        self::assertStringContainsString('1 pending runtime', $broken['summary']);

        $custom = $diagnose('accordion', 'custom');
        self::assertSame(0, $custom['counts']['fail'] ?? 0);
        self::assertGreaterThan(0, $custom['unknown_counts']['manual_review']);
        $byCheck = array_column($custom['findings'], null, 'check');
        self::assertSame('manual_review', $byCheck['component_controller_file']['unknown_reason']);
        self::assertSame('runtime_pending', $byCheck['component_runtime_verification']['unknown_reason']);
        self::assertFalse($byCheck['component_runtime_verification']['evidence']['application_executed']);
    }

    public function testDoctorAllInstalledDetectsPartialInstallsAndReportsMissingWiring(): void
    {
        mkdir($this->root.'/templates/components', 0777, true);
        file_put_contents($this->root.'/templates/components/ConfirmDialog.html.twig', '<dialog></dialog>');

        $project = (new ProjectInspector())->inspect($this->root);
        $components = (new ReferenceBundle())->components();
        // Planner detection stays strict (all files required), while batch doctor includes partial installs.
        self::assertNotContains('confirm-dialog', (new ComponentWiring())->detectInstalledRecipes($project, $components));
        self::assertContains('confirm-dialog', (new ComponentWiring())->detectInstalledRecipes($project, $components, true));

        $command = new CommandTester((new Application())->find('doctor'));
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $result = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('confirm-dialog', $result['data']['detected_components']);
        self::assertSame('fail', $this->findingStatus($result['data']['findings'], 'component_controller_file', 'assets/controllers/uxor_confirm_dialog_controller.js'));
        self::assertGreaterThanOrEqual(1, $result['data']['counts']['fail'] ?? 0);
    }

    public function testConfirmDialogMissingTemplateReverseControllerAndMissingSharedDialog(): void
    {
        $createFile = function (string $relative, string $content): void {
            $full = $this->root.'/'.$relative;
            if (!is_dir(dirname($full))) {
                mkdir(dirname($full), 0777, true);
            }
            file_put_contents($full, $content);
        };

        // 1. All copied files are present, including Button used by the dialog.
        $createFile('templates/components/Button.html.twig', '<button></button>');
        $createFile('templates/components/ConfirmDialog.html.twig', '<dialog></dialog>');
        $createFile('assets/controllers/uxor_confirm_dialog_controller.js', 'export default class {}');
        $createFile('assets/lib/uxor-dialog.js', 'export class DialogController {}');
        $createFile('assets/lib/uxor-turbo.js', 'export const isCachedCopy = () => false;');
        $createFile('assets/lib/uxor-pending.js', 'export const startPending = () => {};');
        $createFile('assets/controllers/uxor_change_cue_controller.js', 'export default class {}');
        $createFile('assets/controllers/uxor_ephemeral_controller.js', 'export default class {}');
        $createFile('src/UXor/Attributes/SafeAttributesExtension.php', "<?php\n");

        $command = new CommandTester((new Application())->find('doctor'));
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $complete = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(0, $complete['data']['counts']['fail'] ?? 0);
        self::assertSame('pass', $this->findingStatus($complete['data']['findings'], 'component_template_file', 'templates/components/ConfirmDialog.html.twig'));
        self::assertSame('pass', $this->findingStatus($complete['data']['findings'], 'component_controller_file', 'assets/controllers/uxor_confirm_dialog_controller.js'));
        self::assertSame('pass', $this->findingStatus($complete['data']['findings'], 'component_shared_module', 'assets/lib/uxor-dialog.js'));

        // 2. Controller survives its template: exact missing template path is diagnosed as fail.
        unlink($this->root.'/templates/components/ConfirmDialog.html.twig');
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $missingTemplate = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('confirm-dialog', $missingTemplate['data']['detected_components']);
        self::assertSame('fail', $this->findingStatus($missingTemplate['data']['findings'], 'component_template_file', 'templates/components/ConfirmDialog.html.twig'));
        self::assertSame('pass', $this->findingStatus($missingTemplate['data']['findings'], 'component_controller_file', 'assets/controllers/uxor_confirm_dialog_controller.js'));

        // 3. Reverse mutation: template exists while controller is missing.
        $createFile('templates/components/ConfirmDialog.html.twig', '<dialog></dialog>');
        unlink($this->root.'/assets/controllers/uxor_confirm_dialog_controller.js');
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $missingController = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('pass', $this->findingStatus($missingController['data']['findings'], 'component_template_file', 'templates/components/ConfirmDialog.html.twig'));
        self::assertSame('fail', $this->findingStatus($missingController['data']['findings'], 'component_controller_file', 'assets/controllers/uxor_confirm_dialog_controller.js'));

        // 4. Shared dialog module wholly deleted while confirm-dialog is present.
        $createFile('assets/controllers/uxor_confirm_dialog_controller.js', 'export default class {}');
        unlink($this->root.'/assets/lib/uxor-dialog.js');
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $missingDialog = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotContains('dialog', $missingDialog['data']['detected_components']);
        self::assertSame('fail', $this->findingStatus($missingDialog['data']['findings'], 'component_shared_module', 'assets/lib/uxor-dialog.js'));
    }

    public function testUnrelatedAppOwnedEditorControllerIsIgnored(): void
    {
        file_put_contents(
            $this->root.'/assets/controllers/editor_controller.js',
            "import { Controller } from '@hotwired/stimulus';\nexport default class extends Controller { connect() { this.element.dataset.ready = '1'; } }\n",
        );

        $project = (new ProjectInspector())->inspect($this->root);
        $components = (new ReferenceBundle())->components();
        self::assertNotContains('editor', (new ComponentWiring())->detectInstalledRecipes($project, $components, true));

        $command = new CommandTester((new Application())->find('doctor'));
        self::assertSame(2, $command->execute(['--project-root' => $this->root, '--all-installed' => true, '--format' => 'json']));
        $batch = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotContains('editor', $batch['data']['detected_components']);
        foreach ($batch['data']['findings'] as $finding) {
            self::assertNotSame('assets/controllers/editor_controller.js', $finding['subject'] ?? null);
        }

        // Explicitly checking --component=editor only checks the Schema v3 uxor_editor_controller.js path.
        $explicitFindings = $this->findings((new ReferenceBundle())->component('editor'));
        foreach ($explicitFindings as $finding) {
            self::assertNotSame('assets/controllers/editor_controller.js', $finding['subject'] ?? null);
        }
        self::assertSame('fail', $this->findingStatus($explicitFindings, 'component_controller_file', 'assets/controllers/uxor_editor_controller.js'));
    }

    public function testStylesheetImportResolvesRelativePathsAcrossDirectories(): void
    {
        file_put_contents($this->root.'/composer.json', json_encode([
            'require' => ['symfony/asset-mapper' => '^8.2'],
            'extra' => [
                'uxor' => [
                    'paths' => [
                        'app-stylesheet' => 'assets/app.css',
                        'styles-dir' => 'assets/styles',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($this->root.'/assets/styles/uxor-editor.css', '.editor {}');
        // Wrong sibling path must fail when app stylesheet is in assets/app.css and recipe CSS is in assets/styles/.
        file_put_contents($this->root.'/assets/app.css', "@import \"./uxor-editor.css\";\n");

        $component = (new ReferenceBundle())->component('editor');
        $wrong = $this->findings($component);
        self::assertSame('fail', $this->findingStatus($wrong, 'component_stylesheet_import', 'uxor-editor.css'));

        // Correct relative path ./styles/uxor-editor.css must pass.
        file_put_contents($this->root.'/assets/app.css', "@import \"./styles/uxor.css\";\n@import \"./styles/uxor-editor.css\";\n");
        $right = $this->findings($component);
        self::assertSame('pass', $this->findingStatus($right, 'component_stylesheet_import', 'uxor-editor.css'));
    }

    private function findings(array $component, string $profile = 'auto'): array
    {
        return (new ComponentWiring())->findings((new ProjectInspector())->inspect($this->root), $component, $profile);
    }

    private function findingStatus(array $findings, string $check, string $subject): string
    {
        foreach ($findings as $finding) {
            if ($finding['check'] === $check && $finding['subject'] === $subject) {
                return $finding['status'];
            }
        }
        self::fail('Expected component finding is missing.');
    }
}
