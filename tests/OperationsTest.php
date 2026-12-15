<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Minspec\UXor\Console\Application;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use Minspec\UXor\ProjectDoctor;
use Minspec\UXor\ProjectInspector;
use Minspec\UXor\ReferenceBundle;

final class OperationsTest extends TestCase
{
    private string $directory;
    private Operations $operations;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/uxor-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/references/docs/modal', 0777, true);
        $text = "# Modal\nAccessible café dialog.\n";
        file_put_contents($this->directory.'/references/docs/modal/README.md', $text);
        file_put_contents($this->directory.'/references/index.json', json_encode([
            'schema_version' => 3,
            'source' => [
                'repository' => 'https://github.com/minspec/uxor',
                'ref' => '0.4.0',
                'inputs_sha256' => str_repeat('a', 64),
                'manifest_sha256' => str_repeat('b', 64),
                'license' => 'MIT',
            ],
            'components' => [
                'modal' => [
                    'summary' => 'Accessible dialog',
                    'category' => 'overlay',
                    'manifest' => ['name' => 'modal'],
                    'interaction' => [
                        'controller_files' => ['assets/controllers/uxor_modal_controller.js'],
                        'stylesheets' => [],
                        'php_classes' => [],
                    ],
                    'documentation' => 'modal/README.md',
                    'source_url' => 'https://example.test/modal',
                ],
            ],
            'documents' => [
                'modal/README.md' => [
                    'path' => 'docs/modal/README.md',
                    'sha256' => hash('sha256', $text),
                    'source_url' => 'https://example.test/modal',
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        mkdir($this->directory.'/app');
        mkdir($this->directory.'/workflows');
        file_put_contents($this->directory.'/workflows/customer-management.md', "# Customer management\nSave café details, then show feedback.\n");
        file_put_contents($this->directory.'/app/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'require-dev' => ['symfony/ux-turbo' => '^3.5'],
        ], JSON_THROW_ON_ERROR));
        $this->operations = new Operations(
            new ReferenceBundle($this->directory.'/references', $this->directory.'/workflows'),
            new ProjectInspector(),
            new ProjectDoctor(),
        );
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testCatalogSearchAndDocumentPaginationPreserveUnicodeAndUnknownPathsFail(): void
    {
        $result = $this->operations->run('catalog', ['query' => 'dialog']);
        self::assertSame('modal', $result['data']['items'][0]['name']);
        self::assertSame([], $this->operations->run('catalog', ['query' => 'nonexistent'])['data']['items']);
        self::assertSame('failed', $this->operations->run('component', ['name' => 'nonexistent'])['status']);
        self::assertSame('failed', $this->operations->run('reference', ['path' => '../../app/composer.json'])['status']);
        $text = '';
        $offset = 0;
        do {
            $page = $this->operations->run('reference', ['path' => 'modal/README.md', 'offset' => $offset, 'limit' => 1]);
            json_encode($page, JSON_THROW_ON_ERROR);
            $text .= $page['data']['content'];
            $offset = $page['data']['next_offset'];
        } while (null !== $offset);
        self::assertSame(file_get_contents($this->directory.'/references/docs/modal/README.md'), $text);
    }

    public function testTamperedOrEscapingIndexedReferenceCannotBeRead(): void
    {
        file_put_contents($this->directory.'/references/docs/modal/README.md', 'modified');
        self::assertSame('failed', $this->operations->run('reference', ['path' => 'modal/README.md'])['status']);
        unlink($this->directory.'/references/docs/modal/README.md');
        symlink($this->directory.'/app/composer.json', $this->directory.'/references/docs/modal/README.md');
        self::assertSame('failed', $this->operations->run('reference', ['path' => 'modal/README.md'])['status']);
    }

    public function testWorkflowUsesUXorProvenanceSharedPaginationAndWhitelist(): void
    {
        $tester = new CommandTester((new Application($this->operations))->find('workflow'));
        self::assertSame(0, $tester->execute(['name' => 'customer-management', '--limit' => 12, '--format' => 'json']));
        $page = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('uxor-authored', $page['data']['source']['type']);
        self::assertSame('minspec/uxor-companion', $page['data']['source']['package']);
        self::assertSame('minspec/uxor-companion', $page['reference']['package']);
        self::assertArrayNotHasKey('uxor', $page['reference']);
        self::assertSame(hash_file('sha256', $this->directory.'/workflows/customer-management.md'), $page['data']['sha256']);
        self::assertTrue($page['data']['truncated']);
        $next = $this->operations->run('workflow', ['name' => 'customer-management', 'offset' => $page['data']['next_offset']]);
        self::assertSame(file_get_contents($this->directory.'/workflows/customer-management.md'), $page['data']['content'].$next['data']['content']);
        self::assertSame('failed', $this->operations->run('workflow', ['name' => '../app/composer.json'])['status']);
        unlink($this->directory.'/workflows/customer-management.md');
        symlink($this->directory.'/app/composer.json', $this->directory.'/workflows/customer-management.md');
        self::assertSame('failed', $this->operations->run('workflow', ['name' => 'customer-management'])['status']);
    }

    public function testInspectionDistinguishesDeclaredInstalledAndLockedFacts(): void
    {
        file_put_contents($this->directory.'/app/composer.lock', json_encode(['packages' => [['name' => 'symfony/ux-turbo', 'version' => 'v3.5.1']]], JSON_THROW_ON_ERROR));
        $result = $this->operations->run('inspect', ['project_root' => $this->directory.'/app']);
        self::assertSame('require-dev', $result['data']['packages']['symfony/ux-turbo']['declared_in']);
        self::assertNull($result['data']['packages']['symfony/ux-turbo']['installed_version']);
        self::assertSame('v3.5.1', $result['data']['packages']['symfony/ux-turbo']['locked_version']);
        self::assertArrayHasKey('minspec/uxor-companion', $result['data']['packages']);
        self::assertArrayNotHasKey('xormania/uxor', $result['data']['packages']);
        self::assertArrayNotHasKey('xormania/uxor-companion', $result['data']['packages']);
        self::assertArrayHasKey('minspec/symple', $result['data']['packages']);
        self::assertArrayNotHasKey('xormania/php-xor', $result['data']['packages']);
        self::assertSame('unknown', $result['data']['component_evidence']['provenance']);
        mkdir($this->directory.'/app/vendor/composer', 0777, true);
        file_put_contents($this->directory.'/app/vendor/composer/installed.json', json_encode(['packages' => [['name' => 'symfony/ux-turbo', 'version' => 'v3.5.0']]], JSON_THROW_ON_ERROR));
        $result = $this->operations->run('inspect', ['project_root' => $this->directory.'/app']);
        self::assertSame('v3.5.0', $result['data']['packages']['symfony/ux-turbo']['installed_version']);

        $mate = new Capabilities($this->operations, $this->directory.'/app');
        $encoded = ResponseEncoder::decode($mate->project());
        self::assertSame('completed', $encoded['untrusted_data']['status']);
    }

    public function testDoctorReportsRuntimeDevPlacementAndUnknownWiring(): void
    {
        $result = $this->operations->run('doctor', ['project_root' => $this->directory.'/app']);
        self::assertSame('incomplete', $result['status']);
        $failures = array_values(array_filter($result['data']['findings'], static fn (array $finding): bool => 'fail' === $finding['status']));
        self::assertSame('symfony/ux-turbo', $failures[0]['subject']);
        self::assertGreaterThan(0, $result['data']['counts']['unknown']);
        $byCheck = array_column($result['data']['findings'], null, 'check');
        self::assertSame('not_applicable', $byCheck['component_wiring']['unknown_reason']);
        self::assertStringContainsString('--all-installed', $byCheck['component_wiring']['suggested_action']);
        self::assertSame([], $result['changes']);
    }

    public function testDoctorSeparatesPrerequisitesFromAnEmptyBatch(): void
    {
        $app = $this->directory.'/app';
        $filesystem = new Filesystem();
        $filesystem->dumpFile($app.'/composer.json', json_encode(['require' => [
            'symfony/twig-bundle' => '^8.2',
            'symfony/ux-twig-component' => '^3.9',
        ]], JSON_THROW_ON_ERROR));
        $filesystem->dumpFile($app.'/bin/console', '');
        $tester = new CommandTester((new Application($this->operations))->find('doctor'));
        self::assertSame(2, $tester->execute(['--project-root' => $app, '--all-installed' => true, '--format' => 'json']));
        $cli = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        $mate = new Capabilities($this->operations, $app);
        self::assertSame($cli, ResponseEncoder::decode($mate->doctor(allInstalled: true))['untrusted_data']);
        self::assertSame('incomplete', $cli['status']);
        self::assertSame([], $cli['data']['detected_components']);
        self::assertSame(7, $cli['data']['counts']['unknown']);
        self::assertSame(['prerequisite' => 6, 'not_applicable' => 1], $cli['data']['unknown_counts']);
        foreach ($cli['data']['findings'] as $finding) {
            if ('unknown' === $finding['status']) {
                self::assertNotEmpty($finding['suggested_action']);
                if ('component_wiring' === $finding['check']) {
                    self::assertSame('not_applicable', $finding['unknown_reason']);
                    self::assertStringNotContainsString('--all-installed', $finding['suggested_action']);
                } else {
                    self::assertSame('prerequisite', $finding['unknown_reason']);
                }
            }
        }
    }

    public static function stimulusBootstraps(): iterable
    {
        $legacy = 'assets/bootstrap.js';
        $flex = 'assets/stimulus_bootstrap.js';
        $custom = 'frontend/start.js';

        yield 'legacy' => [[$legacy], null, '', $legacy, 'pass'];
        yield 'current Flex' => [[$flex], null, '', $flex, 'pass'];
        yield 'both present' => [[$legacy, $flex], null, 'assetmapper', null, 'unknown'];
        yield 'neither present' => [[], null, '', null, 'unknown'];
        yield 'explicit default resolves ambiguity' => [[$legacy, $flex], $legacy, '', $legacy, 'pass'];
        yield 'explicit default missing' => [[$flex], $legacy, '', $legacy, 'unknown'];
        yield 'explicit relocated' => [[$legacy, $custom], $custom, '', $custom, 'pass'];
        yield 'explicit relocated missing' => [[$legacy, $flex], $custom, '', $custom, 'unknown'];
        yield 'custom profile' => [[$flex], null, 'custom', $legacy, 'unknown'];
        yield 'custom profile with override' => [[$custom], $custom, 'custom', $custom, 'pass'];
    }

    #[DataProvider('stimulusBootstraps')]
    public function testDoctorSelectsTheSameStimulusBootstrapForCliAndMate(
        array $files,
        ?string $override,
        string $profile,
        ?string $expected,
        string $status,
    ): void {
        $app = $this->directory.'/app';
        $filesystem = new Filesystem();
        foreach ($files as $file) {
            $filesystem->dumpFile($app.'/'.$file, '// Static file presence only.');
        }
        if (null !== $override) {
            $filesystem->dumpFile($app.'/composer.json', json_encode([
                'extra' => ['uxor' => ['paths' => ['bootstrap-js' => $override]]],
            ], JSON_THROW_ON_ERROR));
        }

        $tester = new CommandTester((new Application($this->operations))->find('doctor'));
        self::assertSame(2, $tester->execute(['--project-root' => $app, '--asset-profile' => $profile, '--format' => 'json']));
        $cli = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        $mate = new Capabilities($this->operations, $app);
        self::assertSame($cli, ResponseEncoder::decode($mate->doctor(assetProfile: $profile))['untrusted_data']);
        $setup = array_column(array_filter($cli['data']['findings'], static fn (array $finding): bool => 'setup_file' === $finding['check']), null, 'subject');
        self::assertCount(4, $setup);
        $bootstrap = $setup[$expected ?? 'Stimulus bootstrap'];
        self::assertSame($status, $bootstrap['status']);
        self::assertSame($expected, (new ProjectInspector())->inspect($app, $profile)['config']['paths']['bootstrap_js']);
        if ('unknown' === $status) {
            $manual = 'custom' === $profile || (null === $expected && 2 === count($files));
            self::assertSame($manual ? 'manual_review' : 'prerequisite', $bootstrap['unknown_reason']);
            self::assertStringContainsString('extra.uxor.paths.bootstrap-js', $bootstrap['suggested_action']);
        }
        if (null === $expected) {
            self::assertSame(['assets/bootstrap.js', 'assets/stimulus_bootstrap.js'], $bootstrap['evidence']['candidates']);
            self::assertSame(2 === count($files), $bootstrap['evidence']['ambiguous']);
        } else {
            self::assertSame($expected, $bootstrap['evidence']['file']);
            self::assertSame('pass' === $status, $bootstrap['evidence']['exists']);
        }
    }

    public function testExplicitProfileCanOverrideProjectCustomProfile(): void
    {
        $app = $this->directory.'/app';
        $filesystem = new Filesystem();
        $filesystem->dumpFile($app.'/composer.json', json_encode(['extra' => ['uxor' => ['asset-profile' => 'custom']]], JSON_THROW_ON_ERROR));
        $filesystem->dumpFile($app.'/assets/stimulus_bootstrap.js', '');

        $mate = new Capabilities($this->operations, $app);
        $config = ResponseEncoder::decode($mate->project())['untrusted_data']['data']['config'];
        self::assertSame('assets/bootstrap.js', $config['paths']['bootstrap_js']);
        $doctor = ResponseEncoder::decode($mate->doctor(assetProfile: 'assetmapper'))['untrusted_data'];
        $statuses = array_column($doctor['data']['findings'], 'status', 'subject');
        self::assertSame('pass', $statuses['assets/stimulus_bootstrap.js']);
    }

    public function testInvalidRootAndMalformedProjectAreStructuredCliErrors(): void
    {
        $application = new Application($this->operations);
        $tester = new CommandTester($application->find('inspect'));
        self::assertSame(1, $tester->execute(['--project-root' => $this->directory, '--format' => 'json']));
        $result = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('failed', $result['status']);
        self::assertSame('invalid_input', $result['error']['type']);
        file_put_contents($this->directory.'/app/composer.json', '{broken');
        self::assertSame('failed', $this->operations->run('inspect', ['project_root' => $this->directory.'/app'])['status']);
        $tester = new CommandTester($application->find('catalog'));
        self::assertSame(1, $tester->execute(['--limit' => 'potato', '--format' => 'json']));
        self::assertSame('invalid_input', json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR)['error']['type']);
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);
        self::assertSame(1, $tester->run(['command' => 'catalog', '--unknown-option' => true, '--format' => 'json']));
        self::assertSame('failed', json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR)['status']);
    }

    public function testMateCapabilitiesMatchOperationsContract(): void
    {
        $root = $this->directory.'/app';
        file_put_contents($root.'/composer.json', json_encode([
            'extra' => ['uxor' => ['kit-source' => 'https://example.test/project-kit', 'kit-ref' => 'preview']],
        ], JSON_THROW_ON_ERROR));
        $mate = new Capabilities($this->operations, $root);
        foreach ([
            ['catalog', [], $mate->catalogResource()],
            ['catalog', ['query' => 'dialog'], $mate->catalog('dialog')],
            ['component', ['name' => 'modal'], $mate->component('modal')],
            ['reference', ['path' => 'modal/README.md'], $mate->nestedReference('modal', 'README.md')],
            ['reference', ['path' => 'modal/README.md', 'offset' => 0, 'limit' => 8], $mate->readReference('modal/README.md', 0, 8)],
            ['reference', ['path' => 'missing.md'], $mate->reference('missing.md')],
            ['reference', ['path' => 'docs/other/missing.md'], $mate->deeplyNestedReference('docs', 'other', 'missing.md')],
            ['doctor', ['component' => 'modal', 'asset_profile' => 'custom'], $mate->doctor('modal', 'custom')],
        ] as [$operation, $arguments, $response]) {
            $expected = $this->operations->run($operation, ['project_root' => $root] + $arguments);
            self::assertIsString($response, $operation);
            self::assertSame([
                '_security_notice' => ResponseEncoder::UNTRUSTED_NOTICE,
                'untrusted_data' => $expected,
            ], ResponseEncoder::decode($response), $operation);
        }

        self::assertSame($this->operations->run('workflow', ['name' => 'customer-management']), $mate->workflowResource('customer-management'));
        self::assertSame($this->operations->run('workflows'), $mate->workflowsResource());
    }

    public function testInspectRejectsComponentPathsWithSymlinkedAncestorsOrSubdirectories(): void
    {
        $app = $this->directory.'/app';
        $outside = $this->directory.'/outside';
        mkdir($outside.'/private', 0777, true);
        file_put_contents($outside.'/private/secret.txt', 'do not expose');
        mkdir($app.'/assets', 0777, true);
        symlink('../../outside', $app.'/assets/pivot');
        mkdir($app.'/templates/components', 0777, true);
        file_put_contents($app.'/templates/components/Button.html.twig', '<button></button>');
        symlink('../../../outside', $app.'/templates/components/linked-dir');

        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => [
                'uxor' => [
                    'component-paths' => ['assets/pivot/private', 'templates/components'],
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $result = $this->operations->run('inspect', ['project_root' => $app]);
        self::assertSame('completed', $result['status']);
        self::assertSame(['templates/components/Button.html.twig'], $result['data']['component_evidence']['files']);

        $mate = new Capabilities($this->operations, $app);
        $encoded = ResponseEncoder::decode($mate->project());
        self::assertSame(['templates/components/Button.html.twig'], $encoded['untrusted_data']['data']['component_evidence']['files']);
    }

    public function testPlanResolvesTransitiveDependenciesAndDiffsProjectWithoutMutating(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        file_put_contents($app.'/importmap.php', "<?php return [];\n");
        mkdir($app.'/assets/styles', 0777, true);
        file_put_contents($app.'/assets/styles/app.css', "@import \"tailwindcss\";\n");

        $tester = new CommandTester((new Application($realOps))->find('plan'));
        self::assertSame(0, $tester->execute([
            'recipes' => ['danger-zone', 'editor'],
            '--project-root' => $app,
            '--format' => 'json',
        ]));
        $result = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('completed', $result['status']);
        self::assertContains('confirm-dialog', $result['data']['transitive_dependencies']);
        self::assertContains('dialog', $result['data']['transitive_dependencies']);
        self::assertContains('@tiptap/core', $result['data']['dependencies']['importmap_missing']);
        self::assertContains('@import "./uxor-editor.css";', $result['data']['dependencies']['stylesheet_imports_missing']);
        self::assertTrue($result['data']['dependencies']['icons_lock_recommended']);
        self::assertContains('<twig:DangerZone>', $result['data']['twig_components']['danger-zone']['components']);

        $mate = new Capabilities($realOps, $app);
        $matePlan = ResponseEncoder::decode($mate->plan('danger-zone,editor'))['untrusted_data'];
        self::assertSame($result['data']['all_recipes'], $matePlan['data']['all_recipes']);
        self::assertSame('completed', $mate->workflowsResource()['status']);
    }

    public function testPlanUsesConfiguredConsolePathForAllSymfonyCommands(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => [
                'uxor' => [
                    'paths' => [
                        'console' => 'tools/symfony-console',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($app.'/importmap.php', "<?php return [];\n");
        mkdir($app.'/assets/styles', 0777, true);
        file_put_contents($app.'/assets/styles/app.css', "@import \"tailwindcss\";\n");

        $result = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['danger-zone', 'editor']]);
        self::assertSame('completed', $result['status']);
        $commands = $result['data']['commands'];
        $symfonyCommands = array_values(array_filter($commands, static fn (string $cmd): bool => str_starts_with($cmd, 'php ')));
        self::assertNotEmpty($symfonyCommands);
        foreach ($symfonyCommands as $cmd) {
            self::assertStringStartsWith('php tools/symfony-console ', $cmd);
            self::assertStringNotContainsString('bin/console', $cmd);
        }
        self::assertTrue(array_any($symfonyCommands, static fn (string $cmd): bool => str_contains($cmd, ' ux:install ')));
        self::assertTrue(array_any($symfonyCommands, static fn (string $cmd): bool => str_contains($cmd, ' importmap:require ')));
        self::assertTrue(array_any($symfonyCommands, static fn (string $cmd): bool => str_ends_with($cmd, ' ux:icons:lock')));
    }

    public function testPlanCoversMissingDependenciesOfAlreadyPresentRequestedRecipes(): void
    {
        $realOps = Operations::create();
        $bundle = new ReferenceBundle();
        $app = $this->directory.'/app';
        // Install every file owned by modal, but leave all of modal's recipe dependencies (dialog, button, attributes, turbo) absent.
        $modal = $bundle->component('modal');
        foreach ($modal['files'] as $relative) {
            $full = $app.'/'.$relative;
            if (!is_dir(dirname($full))) {
                mkdir(dirname($full), 0777, true);
            }
            file_put_contents($full, "fixture\n");
        }

        $result = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['modal', 'theme']]);
        self::assertSame('completed', $result['status']);
        self::assertContains('modal', $result['data']['already_present_heuristic']);
        self::assertContains('dialog', $result['data']['missing_recipes_heuristic']);
        self::assertContains('theme', $result['data']['missing_recipes_heuristic']);

        // Every missing recipe in the resolved graph must be covered by at least one emitted ux:install target.
        $installTargets = [];
        foreach ($result['data']['commands'] as $cmd) {
            if (preg_match('/^php \S+ ux:install ([a-z0-9-]+) /', $cmd, $m)) {
                $installTargets[] = $m[1];
            }
        }
        self::assertContains('theme', $installTargets);
        self::assertNotContains('modal', $installTargets);
        $components = $bundle->components();
        $covered = [];
        foreach ($installTargets as $target) {
            $covered[$target] = true;
            foreach ($components[$target]['resolved_dependencies']['recipes'] ?? [] as $dep) {
                $covered[$dep] = true;
            }
        }
        foreach ($result['data']['missing_recipes_heuristic'] as $missing) {
            self::assertArrayHasKey($missing, $covered, sprintf('Emitted ux:install targets [%s] fail to cover missing dependency "%s".', implode(', ', $installTargets), $missing));
        }
    }

    public function testPlanKeepsAssetRequirementsUnverifiedUnderCustomProfile(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        file_put_contents($app.'/importmap.php', "<?php return [];\n");
        mkdir($app.'/assets/styles', 0777, true);
        file_put_contents($app.'/assets/styles/app.css', "@import \"tailwindcss\";\n");

        $result = $realOps->run('plan', [
            'project_root' => $app,
            'recipes' => ['chart', 'editor'],
            'asset_profile' => 'custom',
        ]);
        self::assertSame('completed', $result['status']);
        $deps = $result['data']['dependencies'];
        self::assertFalse($deps['importmap_checked']);
        self::assertSame([], $deps['importmap_missing']);
        self::assertContains('chart.js', $deps['importmap_unverified']);
        self::assertContains('@tiptap/core', $deps['importmap_unverified']);
        self::assertFalse($deps['stylesheet_imports_checked']);
        self::assertSame([], $deps['stylesheet_imports_missing']);
        self::assertContains('@import "./uxor-editor.css";', $deps['stylesheet_imports_unverified']);
        self::assertFalse(array_any($result['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'importmap:require')));
        self::assertTrue(array_any($result['data']['limitations'], static fn (string $note): bool => str_contains($note, 'importmap.php')));
    }

    public function testPlanNeutralizesOptionLikeConsolePathAgainstPhpCodeExecution(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        $payload = '-rfile_put_contents("pwned","owned");';
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => [
                'uxor' => [
                    'paths' => [
                        'console' => $payload,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($app.'/importmap.php', "<?php return [];\n");
        mkdir($app.'/assets/styles', 0777, true);
        file_put_contents($app.'/assets/styles/app.css', "@import \"tailwindcss\";\n");

        $result = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['editor']]);
        self::assertSame('completed', $result['status']);
        $phpCommands = array_values(array_filter($result['data']['commands'], static fn (string $cmd): bool => str_starts_with($cmd, 'php ')));
        self::assertNotEmpty($phpCommands);
        foreach ($phpCommands as $cmd) {
            self::assertStringStartsWith('php '.escapeshellarg('./'.$payload).' ', $cmd);
            // Executing the emitted command must treat the path as a missing file, never as a PHP -r option.
            $runCmd = escapeshellarg(PHP_BINARY).substr($cmd, 3);
            $proc = proc_open(['sh', '-c', $runCmd], [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $app);
            self::assertIsResource($proc);
            stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit = proc_close($proc);
            self::assertNotSame(0, $exit);
            self::assertFileDoesNotExist($app.'/pwned');
        }

        // Option-like paths using only filename-safe characters (e.g. -r1) also receive a ./ prefix.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['paths' => ['console' => '-r1']]],
        ], JSON_THROW_ON_ERROR));
        $safeCharResult = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['theme']]);
        self::assertSame('completed', $safeCharResult['status']);
        $safePhpCommands = array_values(array_filter($safeCharResult['data']['commands'], static fn (string $cmd): bool => str_starts_with($cmd, 'php ')));
        self::assertNotEmpty($safePhpCommands);
        foreach ($safePhpCommands as $cmd) {
            self::assertStringStartsWith('php ./-r1 ', $cmd);
        }
    }

    public function testPlanCompletedCustomizedButtonEmitsZeroInstallCommandsAndPreservesSentinel(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        mkdir($app.'/templates/components', 0777, true);
        mkdir($app.'/src/UXor/Attributes', 0777, true);
        $sentinel = "<button class=\"app-custom\"><!-- customized-button-sentinel --></button>\n";
        file_put_contents($app.'/templates/components/Button.html.twig', $sentinel);
        file_put_contents($app.'/src/UXor/Attributes/SafeAttributesExtension.php', "<?php\n");

        $result = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('completed', $result['status']);
        self::assertSame([], $result['data']['missing_recipes_heuristic']);
        self::assertSame([], $result['data']['install_targets']);
        self::assertFalse(
            array_any($result['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'ux:install')),
            'Completed plan must emit zero ux:install commands.',
        );
        self::assertSame($sentinel, file_get_contents($app.'/templates/components/Button.html.twig'));
    }

    public function testPlanKbdPresentWithMissingAttributesAndThemeCoversMissingDepsWithoutOverwritingKbd(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        mkdir($app.'/templates/components', 0777, true);
        $sentinel = "<kbd class=\"app-custom\"><!-- customized-kbd --></kbd>\n";
        file_put_contents($app.'/templates/components/Kbd.html.twig', $sentinel);

        $result = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['kbd', 'theme']]);
        self::assertSame('completed', $result['status']);
        self::assertContains('kbd', $result['data']['already_present_heuristic']);
        self::assertContains('attributes', $result['data']['missing_recipes_heuristic']);
        self::assertContains('theme', $result['data']['missing_recipes_heuristic']);
        self::assertContains('attributes', $result['data']['install_targets']);
        self::assertContains('theme', $result['data']['install_targets']);
        self::assertNotContains('kbd', $result['data']['install_targets']);
        self::assertSame($sentinel, file_get_contents($app.'/templates/components/Kbd.html.twig'));
    }

    public function testPlanPreservesConfiguredKitSourceAndExposesSourceOrRefMismatch(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';

        // 1. Custom fork kit-source without kit-ref: exposes mismatch and withholds guessed ux:install commands.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://example.test/acme-uxor']],
        ], JSON_THROW_ON_ERROR));
        $forkNoRef = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('incomplete', $forkNoRef['status']);
        self::assertSame('https://example.test/acme-uxor', $forkNoRef['data']['kit']['repository']);
        self::assertNull($forkNoRef['data']['kit']['ref']);
        self::assertTrue($forkNoRef['data']['kit']['source_mismatch']);
        self::assertSame('source_mismatch', $forkNoRef['data']['kit_mismatch']['type']);
        self::assertNotEmpty($forkNoRef['data']['warnings']);
        self::assertFalse(array_any($forkNoRef['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'ux:install')));

        // 2. Custom fork kit-source with explicit kit-ref: preserves configured fork and ref while warning of mismatch.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://example.test/acme-uxor', 'kit-ref' => '0.3.8']],
        ], JSON_THROW_ON_ERROR));
        $forkWithRef = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('incomplete', $forkWithRef['status']);
        self::assertSame('source_and_ref_mismatch', $forkWithRef['data']['kit_mismatch']['type']);
        self::assertTrue(array_any($forkWithRef['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, '--kit=https://example.test/acme-uxor:0.3.8')));
        self::assertFalse(array_any($forkWithRef['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'github.com/minspec/uxor')));

        // 3. Upstream repo pinned to an older ref via inline kit-source:ref.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://github.com/minspec/uxor:0.3.7']],
        ], JSON_THROW_ON_ERROR));
        $olderRef = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('incomplete', $olderRef['status']);
        self::assertFalse($olderRef['data']['kit']['source_mismatch']);
        self::assertTrue($olderRef['data']['kit']['ref_mismatch']);
        self::assertSame('ref_mismatch', $olderRef['data']['kit_mismatch']['type']);
        self::assertTrue(array_any($olderRef['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, '--kit=https://github.com/minspec/uxor:0.3.7')));

        // 4. Upstream repo with slash-containing inline ref (e.g. feature/new-ui): parsed consistently with kit-ref.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://github.com/minspec/uxor:feature/new-ui']],
        ], JSON_THROW_ON_ERROR));
        $slashRef = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('incomplete', $slashRef['status']);
        self::assertSame('https://github.com/minspec/uxor', $slashRef['data']['kit']['repository']);
        self::assertSame('feature/new-ui', $slashRef['data']['kit']['ref']);
        self::assertFalse($slashRef['data']['kit']['source_mismatch']);
        self::assertTrue($slashRef['data']['kit']['ref_mismatch']);
        self::assertSame('ref_mismatch', $slashRef['data']['kit_mismatch']['type']);
        self::assertTrue(array_any($slashRef['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, '--kit=https://github.com/minspec/uxor:feature/new-ui')));

        // 5. Custom fork URL with port and slash-containing inline ref vs. port-only URL without ref.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://example.test:8443/acme-uxor:release/0.4.0']],
        ], JSON_THROW_ON_ERROR));
        $portAndSlashRef = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('https://example.test:8443/acme-uxor', $portAndSlashRef['data']['kit']['repository']);
        self::assertSame('release/0.4.0', $portAndSlashRef['data']['kit']['ref']);
        self::assertSame('source_and_ref_mismatch', $portAndSlashRef['data']['kit_mismatch']['type']);
        self::assertTrue(array_any($portAndSlashRef['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, '--kit=https://example.test:8443/acme-uxor:release/0.4.0')));

        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://example.test:8443/acme-uxor']],
        ], JSON_THROW_ON_ERROR));
        $portOnly = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertSame('https://example.test:8443/acme-uxor', $portOnly['data']['kit']['repository']);
        self::assertNull($portOnly['data']['kit']['ref']);
        self::assertSame('source_mismatch', $portOnly['data']['kit_mismatch']['type']);
        self::assertFalse(array_any($portOnly['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'ux:install')));

        // 6. Malformed inline ref (traversal / trailing slash) is rejected and does not emit ux:install.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => ['uxor' => ['kit-source' => 'https://github.com/minspec/uxor:../main']],
        ], JSON_THROW_ON_ERROR));
        $badInline = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['button']]);
        self::assertNull($badInline['data']['kit']['ref']);
        self::assertTrue($badInline['data']['kit']['source_mismatch']);
        self::assertFalse(array_any($badInline['data']['commands'], static fn (string $cmd): bool => str_contains($cmd, 'ux:install')));
    }

    public function testPlanDetectsIncompatibleAndUnverifiedComposerConstraints(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';

        // 1. Disjoint pinned constraint (3.20.0 vs ^3.24.0) is flagged as incompatible.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => [
                'php' => '^8.4',
                'twig/html-extra' => '3.20.0',
            ],
        ], JSON_THROW_ON_ERROR));
        $pinnedOld = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['markdown-editor']]);
        self::assertSame('incomplete', $pinnedOld['status']);
        $incompatible = $pinnedOld['data']['dependencies']['composer_incompatible'];
        self::assertNotEmpty($incompatible);
        self::assertContains('twig/html-extra', array_column($incompatible, 'package'));
        self::assertNotEmpty($pinnedOld['data']['warnings']);

        // 2. Broader overlapping constraint (^3.20 vs ^3.24.0) without lock is flagged unverified.
        file_put_contents($app.'/composer.json', json_encode([
            'require' => [
                'php' => '^8.4',
                'twig/html-extra' => '^3.20',
            ],
        ], JSON_THROW_ON_ERROR));
        $broader = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['markdown-editor']]);
        self::assertSame([], $broader['data']['dependencies']['composer_incompatible']);
        self::assertContains('twig/html-extra', array_column($broader['data']['dependencies']['composer_unverified'], 'package'));

        // 3. Same broader constraint with composer.lock pinned to 3.20.0 becomes incompatible.
        file_put_contents($app.'/composer.lock', json_encode([
            'packages' => [['name' => 'twig/html-extra', 'version' => 'v3.20.0']],
        ], JSON_THROW_ON_ERROR));
        $lockedOld = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['markdown-editor']]);
        self::assertSame('incomplete', $lockedOld['status']);
        self::assertContains('twig/html-extra', array_column($lockedOld['data']['dependencies']['composer_incompatible'], 'package'));

        // 4. composer.lock updated to v3.29.0 satisfies ^3.24.0 cleanly.
        file_put_contents($app.'/composer.lock', json_encode([
            'packages' => [['name' => 'twig/html-extra', 'version' => 'v3.29.0']],
        ], JSON_THROW_ON_ERROR));
        $lockedNew = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['markdown-editor']]);
        self::assertSame('completed', $lockedNew['status']);
        self::assertSame([], $lockedNew['data']['dependencies']['composer_incompatible']);
        self::assertSame([], $lockedNew['data']['dependencies']['composer_unverified']);
    }

    public function testPlanResolvesRelativeCssImportPathAndOrdersThemeFirst(): void
    {
        $realOps = Operations::create();
        $app = $this->directory.'/app';
        file_put_contents($app.'/composer.json', json_encode([
            'require' => ['php' => '^8.4'],
            'extra' => [
                'uxor' => [
                    'paths' => [
                        'app-stylesheet' => 'assets/app.css',
                        'styles-dir' => 'assets/styles',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($app.'/importmap.php', "<?php return [];\n");
        mkdir($app.'/assets/styles', 0777, true);
        file_put_contents($app.'/assets/app.css', "@import \"tailwindcss\";\n");

        $plan = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['editor', 'theme']]);
        self::assertSame('completed', $plan['status']);
        self::assertSame(
            ['@import "./styles/uxor.css";', '@import "./styles/uxor-editor.css";'],
            $plan['data']['dependencies']['stylesheet_imports_missing'],
        );

        // Once both relative imports are added to assets/app.css, missing CSS imports drop to empty.
        file_put_contents($app.'/assets/app.css', "@import \"tailwindcss\";\n@import \"./styles/uxor.css\";\n@import \"./styles/uxor-editor.css\";\n");
        $planAfter = $realOps->run('plan', ['project_root' => $app, 'recipes' => ['editor', 'theme']]);
        self::assertSame([], $planAfter['data']['dependencies']['stylesheet_imports_missing']);
    }
}
