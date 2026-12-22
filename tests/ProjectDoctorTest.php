<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use Minspec\UXor\Operations;
use Minspec\UXor\ProjectDoctor;
use Minspec\UXor\ProjectInspector;
use Minspec\UXor\ReferenceBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class ProjectDoctorTest extends TestCase
{
    private string $root;
    private Filesystem $fs;
    private Operations $operations;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/uxor-doctor-'.bin2hex(random_bytes(8));
        $this->fs = new Filesystem();
        $this->operations = Operations::create();
        $this->json('composer.json', ['require' => ['symfony/asset-mapper' => '^8.2']]);
        $this->fs->dumpFile($this->root.'/importmap.php', '<?php return [];');
    }

    protected function tearDown(): void
    {
        $this->fs->remove($this->root);
    }

    public function testWhollyMissingDependenciesAreDiagnosedOnceAcrossMultipleRecipes(): void
    {
        $bundle = new ReferenceBundle();
        foreach (['modal', 'confirm-dialog'] as $name) {
            foreach ($bundle->component($name)['files'] as $file) {
                $this->fs->dumpFile($this->root.'/'.$file, 'fixture');
            }
        }
        $this->json('composer.json', [
            'require' => ['symfony/asset-mapper' => '^8.2'],
            'require-dev' => ['symfony/ux-icons' => '^3.9'],
        ]);

        $batch = $this->doctor(['all_installed' => true]);
        $expected = ['confirm-dialog', 'modal'];
        self::assertSame($expected, $batch['detected_components']);
        self::assertSame(2, $batch['unknown_counts']['runtime_pending']);
        foreach ([
            'templates/components/Button.html.twig' => 'button',
            'assets/controllers/uxor_ephemeral_controller.js' => 'turbo',
            'assets/lib/uxor-dialog.js' => 'dialog',
            'src/UXor/Attributes/SafeAttributesExtension.php' => 'attributes',
        ] as $path => $name) {
            $finding = $this->finding($batch, $path);
            self::assertSame('fail', $finding['status']);
            self::assertSame($name, $finding['evidence']['recipe']);
            self::assertSame($expected, $finding['evidence']['required_by']);
        }
        $icons = $this->finding($batch, 'symfony/ux-icons');
        self::assertSame('fail', $icons['status']);
        self::assertSame('require-dev', $icons['evidence']['declared_in']);
        self::assertSame($expected, $icons['evidence']['required_by']);
        self::assertSame(['^3.9'], $icons['evidence']['required_constraints']);

        $plan = $this->operations->run('plan', ['project_root' => $this->root, 'recipes' => ['modal']]);
        self::assertSame('incomplete', $plan['status']);
        self::assertStringContainsString('symfony/ux-icons', implode(' ', $plan['data']['warnings']));

        $single = $this->doctor(['component' => 'modal']);
        self::assertSame(1, $single['unknown_counts']['runtime_pending']);
        self::assertSame(['modal'], $this->finding($single, 'templates/components/Button.html.twig')['evidence']['required_by']);

        $custom = $this->doctor(['component' => 'modal', 'asset_profile' => 'custom']);
        self::assertSame('manual_review', $this->finding($custom, 'templates/components/Button.html.twig')['unknown_reason']);
        self::assertSame('fail', $this->finding($custom, 'symfony/ux-icons')['status']);
    }

    public function testLockSectionsDistinguishProductionTransitivesFromAbsentAndDevelopmentPackages(): void
    {
        $this->json('composer.lock', [
            'packages' => [['name' => 'symfony/http-foundation', 'version' => 'v8.2.1']],
            'packages-dev' => [['name' => 'symfony/ux-icons', 'version' => 'v3.9.0']],
        ]);
        $data = $this->doctor(['component' => 'data-table']);
        $foundation = $this->finding($data, 'symfony/http-foundation');
        self::assertSame('pass', $foundation['status']);
        self::assertNull($foundation['evidence']['declared_in']);
        self::assertSame('packages', $foundation['evidence']['locked_in']);
        $icons = $this->finding($data, 'symfony/ux-icons');
        self::assertSame('fail', $icons['status']);
        self::assertSame('packages-dev', $icons['evidence']['locked_in']);
        self::assertSame('fail', $this->finding($data, 'twig/extra-bundle')['status']);

        // A production lock is evidence for doctor, while plan still proposes a direct declaration.
        $plan = $this->operations->run('plan', ['project_root' => $this->root, 'recipes' => ['data-table']]);
        self::assertContains('symfony/http-foundation:^8.2', $plan['data']['dependencies']['composer_missing']);
    }

    public function testVersionEvidenceKeepsIncompatibleAndUnverifiedRequirementsDistinct(): void
    {
        $component = ['component' => 'modal'];
        $this->json('composer.json', [
            'require' => ['symfony/ux-icons' => '^3.8', 'twig/html-extra' => '^2.0'],
            'config' => ['vendor-dir' => 'deps'],
        ]);
        $data = $this->doctor($component);
        self::assertSame('manual_review', $this->finding($data, 'symfony/ux-icons')['unknown_reason']);
        self::assertSame('prerequisite', $this->finding($data, 'twig/extra-bundle')['unknown_reason']);
        self::assertSame('fail', $this->finding($data, 'twig/html-extra')['status']);

        $this->json('deps/composer/installed.json', ['packages' => []]);
        $missing = $this->finding($this->doctor($component), 'symfony/ux-icons');
        self::assertSame('manual_review', $missing['unknown_reason']);
        self::assertStringContainsString('installed metadata', $missing['suggested_action']);

        $this->json('deps/composer/installed.json', ['packages' => [['name' => 'symfony/ux-icons', 'version' => 'v3.9.1']]]);
        self::assertSame('pass', $this->finding($this->doctor($component), 'symfony/ux-icons')['status']);

        $this->json('composer.lock', ['packages' => [['name' => 'symfony/ux-icons', 'version' => 'v3.8.1']]]);
        $icons = $this->finding($this->doctor($component), 'symfony/ux-icons');
        self::assertSame('fail', $icons['status']);
        self::assertSame('v3.9.1', $icons['evidence']['installed_version']);
        self::assertSame('v3.8.1', $icons['evidence']['locked_version']);
        self::assertStringContainsString('v3.8.1', $icons['suggested_action']);
    }

    public function testManifestFallbackTraversesIndirectDependenciesWithoutLooping(): void
    {
        $index = [];
        foreach (['screen' => 'dialog', 'dialog' => 'leaf', 'leaf' => 'dialog'] as $name => $dependency) {
            $index[$name] = ['documentation' => $name.'/README.md', 'manifest' => ['dependencies' => ['recipe' => [$dependency]]]];
        }
        $index['leaf']['files'] = ['templates/components/Leaf.html.twig'];
        $index['leaf']['manifest']['dependencies']['composer'] = ['example/runtime:^1.0'];
        $project = (new ProjectInspector())->inspect($this->root);
        $findings = (new ProjectDoctor())->findings($project, ['name' => 'screen'] + $index['screen'], allComponents: $index);
        $file = $this->finding(['findings' => $findings], 'templates/components/Leaf.html.twig');
        self::assertSame('fail', $file['status']);
        self::assertSame(['screen'], $file['evidence']['required_by']);
        $package = $this->finding(['findings' => $findings], 'example/runtime');
        self::assertSame(['screen'], $package['evidence']['required_by']);
        self::assertSame('prerequisite', $package['unknown_reason']);
    }

    private function doctor(array $arguments): array
    {
        $result = $this->operations->run('doctor', ['project_root' => $this->root] + $arguments);
        self::assertSame('incomplete', $result['status'], $result['summary']);
        self::assertSame([], $result['changes']);

        return $result['data'];
    }

    private function finding(array $data, string $subject): array
    {
        $matches = array_filter($data['findings'], static fn (array $finding): bool => $subject === $finding['subject']);
        self::assertCount(1, $matches, $subject);

        return reset($matches);
    }

    private function json(string $file, array $contents): void
    {
        $this->fs->dumpFile($this->root.'/'.$file, json_encode($contents, JSON_THROW_ON_ERROR));
    }
}
