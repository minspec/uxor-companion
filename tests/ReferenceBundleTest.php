<?php

declare(strict_types=1);

namespace Minspec\UXor\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\AI\Mate\Encoding\ResponseEncoder;
use Symfony\Component\Console\Tester\CommandTester;
use Minspec\UXor\Console\Application;
use Minspec\UXor\Mate\Capabilities;
use Minspec\UXor\Operations;
use Minspec\UXor\ProjectDoctor;
use Minspec\UXor\ProjectInspector;
use Minspec\UXor\ReferenceBundle;
use Minspec\UXor\Tools\PackageInstallGuide;
use Minspec\UXor\Tools\ReferenceGenerator;

require_once dirname(__DIR__).'/tools/ReferenceGenerator.php';
require_once dirname(__DIR__).'/tools/PackageInstallGuide.php';

final class ReferenceBundleTest extends TestCase
{
    private string $directory;
    private string $source;
    private string $output;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/uxor-reference-'.bin2hex(random_bytes(8));
        $this->source = $this->directory.'/source';
        $this->output = $this->directory.'/bundle';
        $files = [
            'manifest.json' => json_encode(['name' => 'UXor fixture', 'homepage' => ReferenceGenerator::REPOSITORY, 'license' => 'MIT'], JSON_THROW_ON_ERROR),
            'README.md' => "# Fixture\n\n[Local](button/README.md)\n[Source](tools/example.php#example)\n![Logo](icon.svg)\n<p align=\"center\">\n  <img src=\"icon.svg\" width=\"72\" alt=\"UXor\">\n  <a href=\"tools/example.php#example\">Source HTML</a>\n  <a href=\"INSTALL.md\">Bundled HTML</a>\n  <a href=\"https://example.com/\">External HTML</a>\n  <a href=\"#fixture\">Fragment HTML</a>\n</p>\nInline code `<a href=\"missing.html\">` and `<img src=\"missing.png\">` stay untouched.\n\n```html\n<a href=\"missing.html\">Example</a>\n<img src=\"missing.png\" alt=\"Example\">\n```\n<https://raw.githubusercontent.com/minspec/uxor/main/FOR-AGENTS.md>\n[Release](https://github.com/minspec/uxor/blob/1.0.0/CHANGELOG.md)\n",
            'FOR-AGENTS.md' => "# Agents\n\n[Usage](docs/GUIDE.md)\n[Tools](tools)\n",
            'INSTALL.md' => "# Install\n",
            'docs/GUIDE.md' => "# Guide\n\n[Component](../button/README.md)\n",
            'docs/EXTRA.md' => "# Extra\n",
            'docs/RECIPES.md' => "# Recipes\n\n## Basic components\n\n| Install | Description |\n|---|---|\n| [`button`](../button/README.md) | A useful button. |\n",
            'docs/PROJECT-AGENTS-SNIPPET.md' => "# Project guidance\n",
            'docs/APPLICATION-TESTING.md' => "# Application tests\n\n[Patterns](https://github.com/minspec/uxor/blob/main/docs/TESTING.md)\n",
            'LICENSE' => "MIT fixture license\n",
            'NOTICE' => "Fixture notice\n",
            'button/manifest.json' => '{"name":"Button","type":"component","dependencies":{"composer":["symfony/ux-twig-component:^3.9"]}}',
            'button/README.md' => "# Button\n\n[Guide](../docs/GUIDE.md)\n",
            'button/templates/Button.html.twig' => "<button>{% block content %}{% endblock %}</button>\n",
            'icon.svg' => "<svg/>\n",
            'tools/example.php' => "<?php // Example\n",
            // The latest version heading is the default ref, unreleased entries or not: never a branch.
            'CHANGELOG.md' => "# Changelog\n\n## [Unreleased]\n\n### Fixed\n\n- A fix.\n\n## [1.4.0] - 2026-01-02\n\n## [1.0.0] - 2025-01-01\n",
        ];
        foreach ($files as $path => $content) {
            if (!is_dir(dirname($this->source.'/'.$path))) {
                mkdir(dirname($this->source.'/'.$path), 0777, true);
            }
            file_put_contents($this->source.'/'.$path, $content);
        }
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $entry) {
            $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($this->directory);
    }

    public function testGenerationIsDeterministicAndRecordsItsInputs(): void
    {
        $generator = new ReferenceGenerator();
        $files = $generator->build($this->source);
        self::assertSame($files, $generator->build($this->source));

        $index = json_decode($files['index.json'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(3, $index['schema_version']);
        self::assertEqualsCanonicalizing(['repository', 'ref', 'inputs_sha256', 'manifest_sha256', 'license'], array_keys($index['source']));
        self::assertSame('1.4.0', $index['source']['ref']);
        self::assertSame(['button'], array_keys($index['components']));
        self::assertSame('A useful button.', $index['components']['button']['summary']);
        self::assertSame('Basic components', $index['components']['button']['category']);
        self::assertSame(['symfony/ux-twig-component:^3.9'], $index['components']['button']['manifest']['dependencies']['composer']);
        self::assertSame('button/README.md', $index['components']['button']['documentation']);
        self::assertSame(ReferenceGenerator::REPOSITORY.'/tree/1.4.0/button', $index['components']['button']['source_url']);
        self::assertSame(ReferenceGenerator::REPOSITORY.'/blob/1.4.0/README.md', $index['documents']['README.md']['source_url']);
        self::assertSame(hash_file('sha256', $this->source.'/README.md'), $index['documents']['README.md']['source_sha256']);
        self::assertSame(hash('sha256', $files['docs/README.md']), $index['documents']['README.md']['sha256']);
        self::assertSame(self::inputsDigest($index), $index['source']['inputs_sha256']);

        // The inputs' digest is sha256sum's lines for the sorted input paths, hashed again.
        $lines = '';
        foreach ([
            'FOR-AGENTS.md',
            'INSTALL.md',
            'LICENSE',
            'NOTICE',
            'README.md',
            'button/README.md',
            'button/manifest.json',
            'docs/APPLICATION-TESTING.md',
            'docs/GUIDE.md',
            'docs/PROJECT-AGENTS-SNIPPET.md',
            'docs/RECIPES.md',
            'manifest.json',
        ] as $path) {
            $lines .= hash_file('sha256', $this->source.'/'.$path).'  '.$path."\n";
        }
        self::assertSame(hash('sha256', $lines), $index['source']['inputs_sha256']);

        self::assertSame("# Application tests\n\n[Patterns](".ReferenceGenerator::REPOSITORY."/blob/1.4.0/docs/TESTING.md)\n", $files['docs/docs/APPLICATION-TESTING.md']);

        // A copied document stays a relative link; any other file of the repository is linked at the ref.
        self::assertStringContainsString('[Local](button/README.md)', $files['docs/README.md']);
        self::assertStringContainsString('[Source]('.ReferenceGenerator::REPOSITORY.'/blob/1.4.0/tools/example.php#example)', $files['docs/README.md']);
        self::assertStringContainsString('![Logo](https://raw.githubusercontent.com/minspec/uxor/1.4.0/icon.svg)', $files['docs/README.md']);
        self::assertStringContainsString('<img src="https://raw.githubusercontent.com/minspec/uxor/1.4.0/icon.svg" width="72" alt="UXor">', $files['docs/README.md']);
        self::assertStringContainsString('<a href="'.ReferenceGenerator::REPOSITORY.'/blob/1.4.0/tools/example.php#example">Source HTML</a>', $files['docs/README.md']);
        self::assertStringContainsString('<a href="INSTALL.md">Bundled HTML</a>', $files['docs/README.md']);
        self::assertStringContainsString('<a href="https://example.com/">External HTML</a>', $files['docs/README.md']);
        self::assertStringContainsString('<a href="#fixture">Fragment HTML</a>', $files['docs/README.md']);
        self::assertStringContainsString('Inline code `<a href="missing.html">` and `<img src="missing.png">` stay untouched.', $files['docs/README.md']);
        self::assertStringContainsString("```html\n<a href=\"missing.html\">Example</a>\n<img src=\"missing.png\" alt=\"Example\">\n```", $files['docs/README.md']);
        self::assertStringContainsString('[Tools]('.ReferenceGenerator::REPOSITORY.'/tree/1.4.0/tools)', $files['docs/FOR-AGENTS.md']);
        self::assertStringContainsString('<https://raw.githubusercontent.com/minspec/uxor/1.4.0/FOR-AGENTS.md>', $files['docs/README.md']);
        // A link to a fixed tag is kept as written.
        self::assertStringContainsString('[Release](https://github.com/minspec/uxor/blob/1.0.0/CHANGELOG.md)', $files['docs/README.md']);

        // An explicit ref pins links that follow a moving branch without changing inputs_sha256.
        $tagged = $generator->build($this->source, '2.0.0');
        self::assertStringContainsString('<https://raw.githubusercontent.com/minspec/uxor/2.0.0/FOR-AGENTS.md>', $tagged['docs/README.md']);
        self::assertStringContainsString('/blob/2.0.0/tools/example.php#example', $tagged['docs/README.md']);
        self::assertStringContainsString('<img src="https://raw.githubusercontent.com/minspec/uxor/2.0.0/icon.svg" width="72" alt="UXor">', $tagged['docs/README.md']);
        self::assertStringContainsString('<a href="'.ReferenceGenerator::REPOSITORY.'/blob/2.0.0/tools/example.php#example">Source HTML</a>', $tagged['docs/README.md']);
        self::assertSame($index['source']['inputs_sha256'], json_decode($tagged['index.json'], true)['source']['inputs_sha256']);
    }

    public function testProvenanceNamesNoCommitAndIgnoresTheCheckoutState(): void
    {
        $generator = new ReferenceGenerator();
        $before = $generator->build($this->source);
        self::assertArrayNotHasKey('revision', json_decode($before['index.json'], true)['source']);

        // The same inputs in a Git checkout, committed, then edited without a commit.
        $this->git(['init', '--quiet']);
        $this->git(['add', '.']);
        $this->git(['-c', 'user.name=fixture', '-c', 'user.email=fixture@example.test', 'commit', '--quiet', '-m', 'Fixture']);
        $head = $this->git(['rev-parse', 'HEAD']);
        $after = $generator->build($this->source);
        self::assertSame($before, $after);
        foreach ($after as $path => $content) {
            self::assertStringNotContainsString($head, $content, $path);
            self::assertStringNotContainsString(substr($head, 0, 7), $content, $path);
        }

        // A file that is not an input changes nothing; an uncommitted input is read as it is.
        file_put_contents($this->source.'/tools/example.php', "<?php // Changed\n");
        file_put_contents($this->source.'/button/templates/Button.html.twig', "<button></button>\n");
        file_put_contents($this->source.'/unrelated.txt', "untracked\n");
        self::assertSame($before, $generator->build($this->source));

        file_put_contents($this->source.'/button/README.md', "# Button, changed\n");
        $changed = $generator->build($this->source);
        self::assertSame("# Button, changed\n", $changed['docs/button/README.md']);
        self::assertNotSame(
            json_decode($before['index.json'], true)['source']['inputs_sha256'],
            json_decode($changed['index.json'], true)['source']['inputs_sha256'],
        );
    }

    public function testKitComposerRequirementsReachEveryRecipeGuideAndPlan(): void
    {
        $framework = 'symfony/framework-bundle:^8.2';
        $kit = json_decode(file_get_contents($this->source.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $kit['dependencies']['composer'] = [$framework];
        file_put_contents($this->source.'/manifest.json', json_encode($kit, JSON_THROW_ON_ERROR));
        mkdir($this->source.'/theme');
        file_put_contents($this->source.'/docs/RECIPES.md', "| [`theme`](../theme/README.md) | Theme styles. |\n", FILE_APPEND);
        file_put_contents($this->source.'/theme/manifest.json', '{"name":"Theme"}');
        file_put_contents($this->source.'/theme/README.md', "# Theme\n\n::: installation\n");
        file_put_contents($this->source.'/button/README.md', "# Button\n\n::: installation\n");

        $files = (new ReferenceGenerator())->build($this->source);
        $references = (new ReferenceBundle())->withSnapshot($files);
        $theme = $references->component('theme');
        $button = $references->component('button');
        self::assertArrayNotHasKey('dependencies', $theme['manifest']);
        self::assertSame([$framework], $theme['resolved_dependencies']['composer']);
        self::assertSame(['symfony/ux-twig-component:^3.9'], $button['manifest']['dependencies']['composer']);
        self::assertSame([$framework, 'symfony/ux-twig-component:^3.9'], $button['resolved_dependencies']['composer']);
        self::assertStringContainsString("Composer packages:** `$framework`", $files['docs/theme/README.md']);
        self::assertStringContainsString("Composer packages:** `$framework`, `symfony/ux-twig-component:^3.9`", $files['docs/button/README.md']);

        $app = $this->directory.'/app';
        mkdir($app);
        file_put_contents($app.'/composer.json', '{}');
        $operations = new Operations($references, new ProjectInspector(), new ProjectDoctor());
        $plan = new CommandTester((new Application($operations))->find('plan'));
        $arguments = ['recipes' => ['theme'], '--project-root' => $app, '--format' => 'json'];
        self::assertSame(0, $plan->execute($arguments));
        $data = json_decode($plan->getDisplay(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertSame([$framework], $data['dependencies']['composer_missing']);
        self::assertContains("composer require '$framework'", $data['commands']);

        file_put_contents($app.'/composer.json', '{"require":{"symfony/framework-bundle":"8.1.*"}}');
        self::assertSame(2, $plan->execute($arguments));
        $data = json_decode($plan->getDisplay(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertSame(['symfony/framework-bundle'], array_column($data['dependencies']['composer_incompatible'], 'package'));

        file_put_contents($app.'/composer.json', '{"require":{"symfony/framework-bundle":"8.2.*"}}');
        $arguments['recipes'][] = 'button';
        self::assertSame(0, $plan->execute($arguments));
        $data = json_decode($plan->getDisplay(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertSame([$framework, 'symfony/ux-twig-component:^3.9'], $data['dependencies']['composer_required']);
        self::assertSame(['symfony/ux-twig-component:^3.9'], $data['dependencies']['composer_missing']);
    }

    public function testCheckReportsStaleFilesWithoutRepairingThem(): void
    {
        [$status, , $error] = $this->referenceScript(['--check']);
        self::assertSame(1, $status);
        self::assertStringContainsString('missing: index.json', $error);

        [$status, $output, $error] = $this->referenceScript([]);
        self::assertSame(0, $status, $error);
        self::assertStringStartsWith('Wrote 11 generated reference files', $output);
        [$status, $output, $error] = $this->referenceScript(['--check']);
        self::assertSame(0, $status, $error);
        self::assertStringStartsWith('Verified 11 generated reference files', $output);

        $index = file_get_contents($this->output.'/index.json');
        file_put_contents($this->source.'/button/README.md', "# Button, changed\n");
        file_put_contents($this->output.'/docs/obsolete.md', "# Left over\n");
        [$status, , $error] = $this->referenceScript(['--check']);
        self::assertSame(1, $status);
        self::assertStringContainsString("  changed: docs/button/README.md\n  unexpected: docs/obsolete.md\n  changed: index.json\n", $error);
        self::assertSame($index, file_get_contents($this->output.'/index.json'));
        self::assertSame("# Button\n\n[Guide](../docs/GUIDE.md)\n", file_get_contents($this->output.'/docs/button/README.md'));
        self::assertFileExists($this->output.'/docs/obsolete.md');

        // Regenerating repairs the bundle and removes leftovers; a check at another ref fails.
        self::assertSame(0, $this->referenceScript([])[0]);
        self::assertFileDoesNotExist($this->output.'/docs/obsolete.md');
        self::assertSame(0, $this->referenceScript(['--check'])[0]);
        self::assertSame(1, $this->referenceScript(['--check', '--ref=1.0.0'])[0]);
    }

    public function testComposerInstallGuideChangesWhenThePackageRequirementChanges(): void
    {
        $template = "# Companion\n\n<!-- package-install:start -->\n<!-- package-install:end -->\n";
        $package = [
            'name' => 'minspec/uxor-companion',
            'type' => 'library',
            'minimum-stability' => 'beta',
            'prefer-stable' => true,
            'require' => ['php' => '>=8.4', 'vendor/experimental' => '^2.0.0-beta1', 'vendor/stable' => '^1.0'],
            'config' => ['allow-plugins' => ['vendor/example-plugin' => true, 'vendor/dev-plugin' => true]],
        ];
        $lock = [
            'packages' => [
                ['name' => 'vendor/experimental', 'version' => '2.0.0-beta1'],
                ['name' => 'vendor/stable', 'version' => '1.0.0'],
                ['name' => 'vendor/example-plugin', 'version' => '1.0.0', 'type' => 'composer-plugin'],
            ],
            'packages-dev' => [
                ['name' => 'vendor/dev-plugin', 'version' => '1.0.0', 'type' => 'composer-plugin'],
            ],
        ];

        $rendered = PackageInstallGuide::render($template, $package, $lock, '1.4.0');
        self::assertSame(1, substr_count($rendered, 'composer require --dev'));
        self::assertStringContainsString("composer require --dev 'minspec/uxor-companion:^1.4.0'", $rendered);
        self::assertStringNotContainsString('minimum-stability', $rendered);
        self::assertStringNotContainsString('prefer-stable', $rendered);
        $runtime = "composer require 'symfony/twig-bundle:^8.2' 'symfony/ux-twig-component:^3.9' symfony/monolog-bundle";
        self::assertStringContainsString($runtime, $rendered);
        self::assertLessThan(strpos($rendered, 'composer require --dev'), strpos($rendered, $runtime));
        self::assertSame(4, substr_count($rendered, '@beta'));
        foreach (['ai-mate', 'ai-mate-composer-plugin', 'ai-monolog-mate-extension', 'ai-symfony-mate-extension'] as $mate) {
            self::assertStringContainsString("'symfony/$mate:^1.0@beta'", $rendered);
        }
        self::assertStringContainsString("composer config 'allow-plugins.vendor/example-plugin' true", $rendered);
        self::assertStringNotContainsString('allow-plugins.minspec/uxor-companion', $rendered);
        self::assertStringNotContainsString('allow-plugins.vendor/dev-plugin', $rendered);
        self::assertStringNotContainsString('vendor/experimental:', $rendered);
        self::assertStringNotContainsString('vendor/stable:', $rendered);
        self::assertStringContainsString('Requires PHP `>=8.4`.', $rendered);

        // A plugin needs its own approval. Project stability choices stay with the consumer.
        $stablePlugin = $package;
        $stablePlugin['name'] = 'example/renamed';
        $stablePlugin['type'] = 'composer-plugin';
        $stablePlugin['minimum-stability'] = 'stable';
        $stablePlugin['prefer-stable'] = false;
        $stablePlugin['require']['php'] = '>=8.5';
        $stablePlugin['require']['composer'] = '^2.8.2';
        $updated = PackageInstallGuide::render($rendered, $stablePlugin, $lock, '2.0.0');
        self::assertStringContainsString('Requires PHP `>=8.5` and Composer `^2.8.2`.', $updated);
        self::assertStringNotContainsString('minimum-stability', $updated);
        self::assertStringNotContainsString('prefer-stable', $updated);
        self::assertStringContainsString("composer config 'allow-plugins.example/renamed' true", $updated);
        self::assertStringContainsString("composer require --dev 'example/renamed:^2.0.0'", $updated);

        // Lock-free fallback still discovers allowed plugins declared in require without leaking dev plugins.
        $noLockPackage = $package;
        $noLockPackage['require']['vendor/example-plugin'] = '^1.0';
        $withoutLock = PackageInstallGuide::render($template, $noLockPackage, null, '1.4.0');
        self::assertStringContainsString("composer config 'allow-plugins.vendor/example-plugin' true", $withoutLock);
        self::assertStringNotContainsString('allow-plugins.vendor/dev-plugin', $withoutLock);

        // End-to-end check via generate-command-guide.php on a fixture copy.
        [$fixtureRoot, $script] = $this->copyGuideFixture();
        $readmePath = $fixtureRoot.'/README.md';
        $sitePath = $fixtureRoot.'/website/site.json';
        $siteBefore = file_get_contents($sitePath);
        $before = file_get_contents($readmePath);
        self::assertIsString($before);
        $manifestPath = $fixtureRoot.'/composer.json';
        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $manifest['name'] = 'example/renamed';
        $manifest['require']['php'] = '>=8.5';
        file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));

        [$status, , $error] = $this->runProcess([PHP_BINARY, $script, '--check']);
        self::assertSame(1, $status, $error);
        self::assertStringContainsString('Stale package install guide', $error);
        self::assertStringContainsString('Stale website install command', $error);
        self::assertSame($before, file_get_contents($readmePath), 'check leaves README.md intact');
        self::assertSame($siteBefore, file_get_contents($sitePath), 'check leaves site.json intact');

        [$status, , $error] = $this->runProcess([PHP_BINARY, $script]);
        self::assertSame(0, $status, $error);
        $after = (string) file_get_contents($readmePath);
        self::assertStringContainsString("composer require --dev 'example/renamed:^", $after);
        self::assertStringContainsString('>=8.5', $after);
        self::assertStringNotContainsString('minspec/uxor-companion:^', $after);
        $site = json_decode(file_get_contents($sitePath), true, flags: JSON_THROW_ON_ERROR);
        $command = $site['install']['command'];
        self::assertStringStartsWith($runtime.' && composer config ', $command);
        self::assertStringContainsString(" && composer require --dev 'example/renamed:^", $command);
        self::assertSame(4, substr_count($command, '@beta'));
        self::assertStringContainsString($command, str_replace([" \\\n    ", "\n"], ' ', $after));
        self::assertSame(0, $this->runProcess([PHP_BINARY, $script, '--check'])[0]);

        // A kit tag cannot supply the Composer package version.
        file_put_contents($fixtureRoot.'/CHANGELOG.md', "# Changelog\n\n## [Unreleased]\n");
        [$status, , $error] = $this->runProcess([PHP_BINARY, $script]);
        self::assertSame(1, $status, $error);
        self::assertStringContainsString('Cannot determine the Companion release', $error);
        self::assertSame($after, file_get_contents($readmePath));
    }

    public function testInstalledCliAndMateReadBothPackageGuides(): void
    {
        $root = dirname(__DIR__);
        $bundle = $root.'/resources/uxor';
        $index = json_decode((string) file_get_contents($bundle.'/index.json'), true, 512, JSON_THROW_ON_ERROR);
        $command = new CommandTester((new Application())->find('reference'));
        $mate = new Capabilities(Operations::create(), $root);

        foreach (['INSTALL.md', 'FOR-AGENTS.md', 'docs/GUIDE.md', 'docs/APPLICATION-TESTING.md'] as $path) {
            $segments = explode('/', $path);
            $resource = ResponseEncoder::decode(1 === count($segments)
                ? $mate->reference($segments[0])
                : $mate->nestedReference($segments[0], $segments[1]))['untrusted_data'];
            self::assertSame('completed', $resource['status'], $path);
            self::assertSame($path, $resource['data']['path']);
            self::assertSame($index['documents'][$path]['sha256'], $resource['data']['sha256']);

            $toolRead = ResponseEncoder::decode($mate->readReference($path, 0, 512))['untrusted_data'];
            self::assertSame('completed', $toolRead['status'], $path);
            self::assertSame($index['documents'][$path]['sha256'], $toolRead['data']['sha256']);

            $offset = 0;
            $text = '';
            do {
                $status = $command->execute(['path' => $path, '--offset' => $offset, '--limit' => 512, '--format' => 'json']);
                self::assertSame(0, $status, $command->getDisplay());
                $page = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR)['data'];
                self::assertSame($offset, $page['offset']);
                self::assertNotSame('', $page['content']);
                self::assertLessThanOrEqual(512, strlen($page['content']));
                $text .= $page['content'];
                $offset = $page['next_offset'];
                if (null !== $offset) {
                    self::assertSame(strlen($text), $offset);
                }
            } while (null !== $offset);
            self::assertSame(file_get_contents($bundle.'/docs/'.$path), $text, $path);
        }

        // Both shipped companion guides live at package root and stay synchronized with generated sections.
        foreach (['README.md', 'OPERATIONS.md'] as $guide) {
            self::assertFileExists($root.'/'.$guide);
            self::assertNotSame('', trim((string) file_get_contents($root.'/'.$guide)));
        }
        [$status, , $error] = $this->runProcess([PHP_BINARY, $root.'/tools/generate-command-guide.php', '--check']);
        self::assertSame(0, $status, $error);
    }

    public function testTheCommandGuideRejectsDriftAndRestoresTheInstalledCommandDefinition(): void
    {
        [$fixtureRoot, $script] = $this->copyGuideFixture();
        $guide = $fixtureRoot.'/OPERATIONS.md';
        $current = file_get_contents($guide);
        self::assertIsString($current);

        $application = new Application();
        foreach (['catalog', 'component', 'doctor', 'inspect', 'mate', 'reference', 'workflow'] as $name) {
            self::assertStringContainsString('### `'.$name.'`', $current);
        }
        $description = $application->find('doctor')->getDefinition()->getOption('asset-profile')->getDescription();
        self::assertStringContainsString($description, $current);

        $stale = str_replace($description, 'Stale option description.', $current);
        self::assertNotSame($current, $stale);
        file_put_contents($guide, $stale);

        [$status, , $error] = $this->runProcess([PHP_BINARY, $script, '--check']);
        self::assertSame(1, $status, $error);
        self::assertStringContainsString('Stale CLI command reference', $error);
        self::assertSame($stale, file_get_contents($guide));

        [$status, , $error] = $this->runProcess([PHP_BINARY, $script]);
        self::assertSame(0, $status, $error);
        self::assertSame($current, file_get_contents($guide));
        self::assertSame(0, $this->runProcess([PHP_BINARY, $script, '--check'])[0]);
    }

    public function testNoReleaseInTheChangelogIsAnErrorNeverABranch(): void
    {
        file_put_contents($this->source.'/CHANGELOG.md', "# Changelog\n\n## [Unreleased]\n\n- A fix.\n");
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no `## [X.Y.Z]` heading');
        (new ReferenceGenerator())->build($this->source);
    }

    public function testWrongRefIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('--ref');
        (new ReferenceGenerator())->build($this->source, '../main');
    }

    public function testSymbolicLinkInputIsRejected(): void
    {
        unlink($this->source.'/INSTALL.md');
        symlink($this->source.'/NOTICE', $this->source.'/INSTALL.md');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not a regular file');
        (new ReferenceGenerator())->build($this->source);
    }

    public function testCatalogDriftIsRejected(): void
    {
        file_put_contents($this->source.'/docs/RECIPES.md', "# No components listed\n");
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('catalog and recipe manifest directories do not match');
        (new ReferenceGenerator())->build($this->source);
    }

    public function testMissingRecipeDependencyIsRejected(): void
    {
        file_put_contents($this->source.'/button/manifest.json', '{"name":"Button","dependencies":{"recipe":["missing"]}}');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('depends on missing recipe');
        (new ReferenceGenerator())->build($this->source);
    }

    public function testBrokenLinkIsRejected(): void
    {
        file_put_contents($this->source.'/docs/GUIDE.md', "# Guide\n\n[Gone](../tools/gone.php)\n");
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('link target is missing');
        (new ReferenceGenerator())->build($this->source);
    }

    public function testBrokenHtmlLinkIsRejected(): void
    {
        file_put_contents($this->source.'/docs/GUIDE.md', "# Guide\n\n<img src=\"../images/gone.png\" alt=\"Gone\">\n");
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('link target is missing');
        (new ReferenceGenerator())->build($this->source);
    }

    public function testUnversionedAgentInstructionLinksAreRejectedInBundledReferences(): void
    {
        $generator = new ReferenceGenerator();

        // Repository-only live-site endpoints inside bundle:omit markers are stripped and HEAD links pin to the release ref.
        file_put_contents(
            $this->source.'/README.md',
            "# Fixture\n\n[Contrib](https://github.com/minspec/uxor/blob/HEAD/CONTRIBUTING.md)\n\n"
            ."<!-- bundle:omit:start -->\nLatest: [llms](https://minspec.github.io/uxor/llms.txt) · [recipes](https://minspec.github.io/uxor/recipes.json)\n<!-- bundle:omit:end -->\n",
        );
        $built = $generator->build($this->source);
        self::assertStringContainsString('[Contrib](https://github.com/minspec/uxor/blob/1.4.0/CONTRIBUTING.md)', $built['docs/README.md']);
        self::assertStringNotContainsString('llms.txt', $built['docs/README.md']);
        self::assertStringNotContainsString('recipes.json', $built['docs/README.md']);

        // Unversioned agent-instruction URLs outside bundle:omit must fail bundle generation.
        foreach (['llms.txt', 'llms-full.txt', 'recipes.json'] as $endpoint) {
            file_put_contents($this->source.'/README.md', "# Fixture\n\n[Index](https://minspec.github.io/uxor/{$endpoint})\n");
            try {
                $generator->build($this->source);
                self::fail("Expected unversioned {$endpoint} link to be rejected.");
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('Unversioned agent-instruction link is forbidden', $exception->getMessage());
            }
        }
    }

    public function testPackagedDocumentsHaveValidHashesAndLocalDestinations(): void
    {
        $root = dirname(__DIR__).'/resources/uxor';
        $index = json_decode((string) file_get_contents($root.'/index.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(ReferenceGenerator::SCHEMA_VERSION, $index['schema_version']);
        self::assertArrayNotHasKey('revision', $index['source']);
        $repository = (string) ($index['source']['repository'] ?? '');
        self::assertMatchesRegularExpression('~^https://github\.com/[a-z0-9-]+/uxor$~', $repository);
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $index['source']['ref']);
        if (version_compare($index['source']['ref'], '0.4.1', '>=')) {
            self::assertSame(ReferenceGenerator::REPOSITORY, $repository);
        }
        self::assertSame(self::inputsDigest($index), $index['source']['inputs_sha256']);
        self::assertSame($index['source'], (new ReferenceBundle($root))->metadata());
        self::assertNotEmpty($index['components']);
        foreach ($index['components'] as $name => $component) {
            self::assertArrayHasKey($component['documentation'], $index['documents'], $name);
            self::assertSame($repository.'/tree/'.$index['source']['ref'].'/'.$name, $component['source_url']);
            foreach ($component['manifest']['dependencies']['recipe'] ?? [] as $dependency) {
                self::assertArrayHasKey($dependency, $index['components'], $name.' -> '.$dependency);
            }
        }
        foreach ($index['documents'] as $key => $document) {
            self::assertSame('docs/'.$key, $document['path']);
            $path = $root.'/'.$document['path'];
            self::assertFileExists($path);
            self::assertSame($document['sha256'], hash_file('sha256', $path), $key);
            self::assertSame($repository.'/blob/'.$index['source']['ref'].'/'.$key, $document['source_url']);
            if (!str_ends_with($path, '.md')) {
                continue;
            }
            $markdown = (string) file_get_contents($path);
            self::assertDoesNotMatchRegularExpression(
                '~https://[a-z0-9-]+\.github\.io/uxor/(?:llms(?:-full)?\.txt|recipes\.json)\b~i',
                $markdown,
                $key.' must not advertise unversioned agent-instruction endpoints in the version-pinned bundle',
            );
            self::assertDoesNotMatchRegularExpression(
                '~https://(?:raw\.githubusercontent\.com/[a-z0-9-]+/uxor/|github\.com/[a-z0-9-]+/uxor/(?:blob|tree)/)(?:main|master|dev|HEAD)/~',
                $markdown,
                $key.' must pin repository links to the release ref',
            );
            preg_match_all('/!?\[[^\]\n]*\]\(([^\s)]+)\)/', $markdown, $matches);
            $targets = $matches[1];
            foreach (self::htmlLinkTargets($markdown) as $htmlTarget) {
                $targets[] = $htmlTarget;
            }
            foreach ($targets as $target) {
                if ('' === $target || preg_match('~^(?:[a-zA-Z][a-zA-Z0-9+.-]*:|/|#)~', $target)) {
                    continue;
                }
                $relative = preg_split('/[?#]/', $target, 2)[0];
                $resolved = realpath(dirname($path).'/'.rawurldecode($relative));
                self::assertNotFalse($resolved, $key.' -> '.$target);
                self::assertStringStartsWith(realpath($root.'/docs').'/', $resolved, $key.' -> '.$target);
            }
        }
    }

    public function testCopiedSkillsCanUseResourcesWithoutEscapingTheirDirectories(): void
    {
        foreach (['uxor-setup', 'uxor-build', 'uxor-verify'] as $name) {
            $content = (string) file_get_contents(dirname(__DIR__).'/skills/'.$name.'/SKILL.md');
            self::assertStringStartsWith("---\nname: ".$name."\n", $content);
            self::assertStringContainsString('uxor://reference/', $content);
            self::assertStringNotContainsString('](../', $content);
            self::assertStringNotContainsString('packages/uxor/resources/uxor/docs/', $content);
        }
    }

    public function testBundledCatalogAndWorkflowLoadCleanlyWithoutMonorepoLeaks(): void
    {
        $bundle = new ReferenceBundle();
        $catalog = $bundle->catalog(query: 'kbd', limit: 10);
        self::assertGreaterThanOrEqual(1, $catalog['total']);
        self::assertContains('kbd', array_column($catalog['items'], 'name'));

        $component = $bundle->component('kbd');
        self::assertSame('kbd/README.md', $component['documentation']);
        self::assertStringContainsString('Kbd', $bundle->document('kbd/README.md')['content']);

        // Schema v3 offline expanded API reference & rich block/primitive metadata.
        $blocks = $bundle->catalog(type: 'block', limit: 50);
        self::assertGreaterThanOrEqual(24, $blocks['total']);
        self::assertContains('resource-index', array_column($blocks['items'], 'name'));
        self::assertContains('billing-overview', array_column($blocks['items'], 'name'));

        $interactive = $bundle->catalog(interactive: true, limit: 50);
        self::assertContains('command-palette', array_column($interactive['items'], 'name'));
        self::assertNotContains('kbd', array_column($interactive['items'], 'name'));

        // Blocks delegating to interactive components (e.g. danger-zone -> confirm-dialog, faq-section -> accordion)
        // match --type=block --interactive=true, while purely static blocks stay non-interactive.
        $interactiveBlocks = $bundle->catalog(type: 'block', interactive: true, limit: 50);
        $interactiveBlockNames = array_column($interactiveBlocks['items'], 'name');
        self::assertContains('danger-zone', $interactiveBlockNames);
        self::assertContains('faq-section', $interactiveBlockNames);
        self::assertNotContains('pricing-table', $interactiveBlockNames);
        self::assertNotContains('billing-overview', $interactiveBlockNames);
        $dangerZone = $bundle->component('danger-zone');
        self::assertTrue($dangerZone['interactive']);
        self::assertFalse($dangerZone['interaction']['ships_controller']);
        self::assertSame([], $dangerZone['interaction']['controllers']);
        self::assertContains('confirm-dialog', $dangerZone['interaction']['delegated_interactive_recipes']);

        $resourceIndex = $bundle->component('resource-index');
        self::assertSame('block', $resourceIndex['type']);
        self::assertSame('ResourceIndex', $resourceIndex['twig_components'][0]['name']);
        self::assertNotEmpty($resourceIndex['twig_components'][0]['props']);
        self::assertNotEmpty($resourceIndex['twig_components'][0]['blocks']);
        self::assertContains('empty-state', $resourceIndex['resolved_dependencies']['recipes']);

        $readme = $bundle->document('resource-index/README.md')['content'];
        self::assertStringNotContainsString('::: api-reference', $readme);
        self::assertStringNotContainsString('::: installation', $readme);
        self::assertStringContainsString('### `<twig:ResourceIndex>`', $readme);
        self::assertStringContainsString('php bin/console ux:install resource-index --kit='.$bundle->metadata()['repository'].':', $readme);

        // Literal currency amounts in expanded API tables are never mangled as PCRE backreferences.
        $dashboardReadme = $bundle->document('dashboard-home/README.md')['content'];
        self::assertStringContainsString("'$48,250'", $dashboardReadme);
        self::assertStringContainsString("'$320.00'", $dashboardReadme);
        self::assertStringNotContainsString("',250'", $dashboardReadme);
        self::assertStringNotContainsString("'0.00'", $dashboardReadme);
        self::assertStringContainsString('$49 / month', $bundle->document('billing-overview/README.md')['content']);

        // Expression defaults (such as random()) stay optional with default_generated: true, not required.
        $passwordInput = $bundle->component('password-input');
        $passwordProps = array_column($passwordInput['twig_components'][0]['props'], null, 'name');
        self::assertFalse($passwordProps['id']['required']);
        self::assertTrue($passwordProps['id']['default_generated'] ?? false);
        self::assertStringContainsString('| `id` | `string` | _generated_ |', $bundle->document('password-input/README.md')['content']);

        $accordion = $bundle->component('accordion');
        $accordionProps = array_column($accordion['twig_components'][0]['props'], null, 'name');
        self::assertFalse($accordionProps['idPrefix']['required']);
        self::assertTrue($accordionProps['idPrefix']['default_generated'] ?? false);
        self::assertContains('twig/extra-bundle', $accordion['manifest']['dependencies']['composer']);
        self::assertContains('symfony/ux-icons:^3.9', $accordion['manifest']['dependencies']['composer']);
        self::assertContains('symfony/ux-icons:^3.9', $accordion['resolved_dependencies']['composer']);
        self::assertNotContains('symfony/ux-icons:^2.20', $accordion['manifest']['dependencies']['composer']);

        // App-bound Live Component base templates stay separate from directly callable twig_components,
        // and PHP #[LiveProp] declarations are extracted for both concrete and abstract Live Components.
        $dataTableLive = $bundle->component('data-table-live');
        self::assertSame([], $dataTableLive['twig_components']);
        self::assertSame('templates/components/DataTableLive.html.twig', $dataTableLive['app_templates'][0]['template'] ?? null);
        self::assertSame('live-component-base', $dataTableLive['app_templates'][0]['kind'] ?? null);
        self::assertSame('App\\UXor\\DataTableLive\\AbstractLiveDataTable', $dataTableLive['app_templates'][0]['base_class'] ?? null);
        $dataTableLiveProps = array_column($dataTableLive['app_templates'][0]['props'] ?? [], null, 'name');
        self::assertSame('array<string, string>', $dataTableLiveProps['filterValues']['type'] ?? null);
        self::assertTrue($dataTableLiveProps['search']['writable'] ?? false);

        $markdownEditor = $bundle->component('markdown-editor');
        self::assertSame(['MarkdownEditor'], array_column($markdownEditor['twig_components'], 'name'));
        self::assertArrayNotHasKey('app_templates', $markdownEditor);
        self::assertSame('App\\UXor\\MarkdownEditor\\MarkdownEditor', $markdownEditor['twig_components'][0]['php_class'] ?? null);
        $mdProps = array_column($markdownEditor['twig_components'][0]['props'], null, 'name');
        self::assertArrayHasKey('id', $mdProps);
        self::assertArrayHasKey('name', $mdProps);
        self::assertArrayHasKey('value', $mdProps);
        self::assertTrue($mdProps['value']['writable'] ?? false);
        $mdReadme = $bundle->document('markdown-editor/README.md')['content'];
        self::assertStringContainsString('App\\UXor\\MarkdownEditor\\MarkdownEditor', $mdReadme);
        self::assertStringContainsString('| `value` | `string` | `\'\'` | The Markdown. (writable LiveProp) |', $mdReadme);

        $workflows = $bundle->workflows();
        self::assertGreaterThanOrEqual(6, count($workflows));
        self::assertContains('crud-resource-screens', array_column($workflows, 'name'));
        self::assertContains('app-shell-dashboard', array_column($workflows, 'name'));

        // Workflow accuracy checks.
        $crudWorkflow = $bundle->workflow('crud-resource-screens')['content'];
        self::assertStringContainsString('layouts,resource-index,resource-detail,form-page,danger-zone', $crudWorkflow);
        $settingsWorkflow = $bundle->workflow('settings-and-team')['content'];
        self::assertStringContainsString('{% block settings_nav %}', $settingsWorkflow);
        self::assertStringNotContainsString('<twig:SectionNav label=', $settingsWorkflow);

        $workflow = $bundle->workflow('customer-management');
        self::assertStringContainsString('AbstractDataTable', $workflow['content']);
        self::assertStringNotContainsString('uxorscient', $workflow['content']);
        self::assertStringNotContainsString('packages/uxor/dev', $workflow['content']);

        // Every App\UXor\<SubNamespace>\<Class> referenced by a shipped workflow must match a real installed PHP class.
        $installedClasses = [];
        foreach ($bundle->components() as $component) {
            foreach ($component['interaction']['php_classes'] ?? [] as $phpPath) {
                if (preg_match('#^src/UXor/(.+)\.php$#', (string) $phpPath, $m)) {
                    $installedClasses['App\\UXor\\'.str_replace('/', '\\', $m[1])] = true;
                }
            }
        }
        foreach ($workflows as $entry) {
            $body = $bundle->workflow($entry['name'])['content'];
            preg_match_all('/\bApp\\\\UXor\\\\[A-Za-z0-9_]+(?:\\\\[A-Za-z0-9_]+)+/', $body, $matches);
            foreach ($matches[0] as $fqcn) {
                self::assertArrayHasKey($fqcn, $installedClasses, sprintf('Workflow "%s" references nonexistent class %s', $entry['name'], $fqcn));
            }
        }
    }

    public function testGeneratorPreservesCurrencyAmountsAndExtractsLivePropsAndDelegatedInteractivity(): void
    {
        file_put_contents($this->source.'/docs/RECIPES.md', <<<'MD'
# Recipes

## Basic components

| Install | Description |
|---|---|
| [`button`](../button/README.md) | A useful button. |
| [`modal`](../modal/README.md) ✦ | Interactive modal. |
| [`live-box`](../live-box/README.md) | PHP-backed live component. |

## Blocks

| Install | Description |
|---|---|
| [`pricing`](../pricing/README.md) | Pricing summary with currency defaults. |
| [`confirm-panel`](../confirm-panel/README.md) | Block delegating to modal. |
MD);

        // Interactive component shipping its own Stimulus controller.
        mkdir($this->source.'/modal/assets/controllers', 0777, true);
        file_put_contents($this->source.'/modal/manifest.json', json_encode([
            'name' => 'Modal',
            'type' => 'component',
            'copy-files' => ['assets/' => 'assets/'],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($this->source.'/modal/README.md', "# Modal\n\n::: installation\n\n::: api-reference\n");
        file_put_contents($this->source.'/modal/assets/controllers/uxor_modal_controller.js', "export default class {}\n");

        // Block with currency amounts ($48,250 and $320.00) and backslash-digit sequences in Twig props.
        mkdir($this->source.'/pricing/templates/components', 0777, true);
        file_put_contents($this->source.'/pricing/manifest.json', json_encode([
            'name' => 'Pricing',
            'type' => 'block',
            'copy-files' => ['templates/' => 'templates/'],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($this->source.'/pricing/README.md', "# Pricing\n\n::: installation\n\n::: api-reference\n");
        file_put_contents($this->source.'/pricing/templates/components/Pricing.html.twig', <<<'TWIG'
{# @prop revenue string Default revenue figure ($48,250). #}
{# @prop orderTotal string Sample order total ($320.00). #}
{% props revenue = '$48,250', orderTotal = '$320.00' %}
<div>{{ revenue }} / {{ orderTotal }}</div>
TWIG);

        // Block delegating to interactive modal.
        mkdir($this->source.'/confirm-panel/templates/components', 0777, true);
        file_put_contents($this->source.'/confirm-panel/manifest.json', json_encode([
            'name' => 'ConfirmPanel',
            'type' => 'block',
            'dependencies' => ['recipe' => ['modal']],
            'copy-files' => ['templates/' => 'templates/'],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($this->source.'/confirm-panel/README.md', "# ConfirmPanel\n\n::: installation\n\n::: api-reference\n");
        file_put_contents($this->source.'/confirm-panel/templates/components/ConfirmPanel.html.twig', "<div></div>\n");

        // Concrete PHP-backed Live Component declaring #[LiveProp] inputs.
        mkdir($this->source.'/live-box/src/UXor/LiveBox', 0777, true);
        mkdir($this->source.'/live-box/templates/components', 0777, true);
        file_put_contents($this->source.'/live-box/manifest.json', json_encode([
            'name' => 'LiveBox',
            'type' => 'component',
            'dependencies' => ['composer' => ['symfony/ux-live-component:^3.5']],
            'copy-files' => ['src/' => 'src/', 'templates/' => 'templates/'],
        ], JSON_THROW_ON_ERROR));
        file_put_contents($this->source.'/live-box/README.md', "# LiveBox\n\n::: installation\n\n::: api-reference\n");
        file_put_contents($this->source.'/live-box/templates/components/LiveBox.html.twig', "<div>{{ this.value }}</div>\n");
        file_put_contents($this->source.'/live-box/src/UXor/LiveBox/LiveBox.php', <<<'PHP'
<?php
namespace App\UXor\LiveBox;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent(name: 'LiveBox', template: 'components/LiveBox.html.twig')]
final class LiveBox
{
    /** Component id. */
    #[LiveProp]
    public string $id = '';

    /** Writable input value ($48,250). */
    #[LiveProp(writable: true)]
    public string $value = '$48,250';
}
PHP);

        $built = (new ReferenceGenerator())->build($this->source);
        $index = json_decode($built['index.json'], true, 512, JSON_THROW_ON_ERROR);

        // Literal currency defaults survive Markdown directive expansion intact.
        self::assertStringContainsString("`'$48,250'`", $built['docs/pricing/README.md']);
        self::assertStringContainsString("`'$320.00'`", $built['docs/pricing/README.md']);
        self::assertStringNotContainsString("',250'", $built['docs/pricing/README.md']);
        self::assertStringNotContainsString("'0.00'", $built['docs/pricing/README.md']);

        // Concrete PHP LiveProp extraction populates index.json and expanded README.
        $liveComp = $index['components']['live-box']['twig_components'][0];
        self::assertSame('App\\UXor\\LiveBox\\LiveBox', $liveComp['php_class']);
        $liveProps = array_column($liveComp['props'], null, 'name');
        self::assertSame("'$48,250'", $liveProps['value']['default']);
        self::assertTrue($liveProps['value']['writable'] ?? false);
        self::assertStringContainsString("`'$48,250'`", $built['docs/live-box/README.md']);
        self::assertStringContainsString('(writable LiveProp)', $built['docs/live-box/README.md']);

        // Delegated interactive block vs static block.
        self::assertTrue($index['components']['confirm-panel']['interactive']);
        self::assertFalse($index['components']['confirm-panel']['interaction']['ships_controller']);
        self::assertSame(['modal'], $index['components']['confirm-panel']['interaction']['delegated_interactive_recipes']);
        self::assertSame([], $index['components']['confirm-panel']['interaction']['controllers']);
        self::assertFalse($index['components']['pricing']['interactive']);
    }

    public function testGenerateReferenceFailsClosedWithoutAutoloaderAndWritesNothing(): void
    {
        $isolated = $this->directory.'/no-vendor';
        mkdir($isolated.'/tools', 0777, true);
        copy(dirname(__DIR__).'/tools/generate-reference.php', $isolated.'/tools/generate-reference.php');
        copy(dirname(__DIR__).'/tools/ReferenceGenerator.php', $isolated.'/tools/ReferenceGenerator.php');
        $out = $isolated.'/out';

        [$status, , $error] = $this->runProcess([
            PHP_BINARY,
            $isolated.'/tools/generate-reference.php',
            '--source='.$this->source,
            '--output='.$out,
        ]);
        self::assertSame(1, $status);
        self::assertStringContainsString('Missing Composer autoloader', $error);
        self::assertDirectoryDoesNotExist($out);
    }

    /**
     * Collects HTML <a href="..."> and <img src="..."> targets outside fenced code blocks and inline code spans.
     *
     * @return list<string>
     */
    private static function htmlLinkTargets(string $markdown): array
    {
        $prose = '';
        $fenceChar = null;
        $fenceLength = 0;
        foreach (preg_split('/(?<=\n)/', $markdown, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            $trimmed = rtrim($line, "\r\n");
            if (null === $fenceChar) {
                if (preg_match('/^ {0,3}(`{3,}|~{3,})(.*)$/', $trimmed, $match) && ('`' !== $match[1][0] || !str_contains($match[2], '`'))) {
                    $fenceChar = $match[1][0];
                    $fenceLength = strlen($match[1]);
                    continue;
                }
                $prose .= $line;
            } elseif (preg_match('/^ {0,3}'.preg_quote($fenceChar, '/').'{'.$fenceLength.',}[ \t]*$/', $trimmed)) {
                $fenceChar = null;
                $fenceLength = 0;
            }
        }

        $targets = [];
        preg_replace_callback(
            '/(?<!`)(`+)(?!`)(?:(?!\r?\n\r?\n).)*?(?<!`)\1(?!`)|<(a|img)(?=\s)((?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+)>/is',
            static function (array $match) use (&$targets): string {
                if (!isset($match[2]) || '' === $match[2]) {
                    return $match[0];
                }
                $attribute = 'img' === strtolower($match[2]) ? 'src' : 'href';
                preg_match_all(
                    '/(?<=\s)([a-zA-Z_:][a-zA-Z0-9_.:-]*)(?:(\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/',
                    $match[3],
                    $attrMatches,
                    PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL,
                );
                foreach ($attrMatches as $attrMatch) {
                    if (strtolower($attrMatch[1]) === $attribute && null !== $attrMatch[2]) {
                        $targets[] = (string) ($attrMatch[3] ?? $attrMatch[4] ?? $attrMatch[5] ?? '');
                    }
                }

                return $match[0];
            },
            $prose,
        );

        return $targets;
    }

    /** The inputs' digest, recomputed from the hashes the index records for each input. */
    private static function inputsDigest(array $index): string
    {
        $inputs = [
            'manifest.json' => $index['source']['manifest_sha256'],
        ];
        foreach ($index['components'] as $name => $component) {
            $inputs[$name.'/manifest.json'] = $component['manifest_sha256'];
            foreach ($component['source_files_sha256'] ?? [] as $filePath => $fileSha) {
                $inputs[$filePath] = $fileSha;
            }
        }
        foreach ($index['documents'] as $path => $document) {
            $inputs[$path] = $document['source_sha256'];
        }

        return ReferenceGenerator::inputsDigest($inputs);
    }

    /** @return array{string, string} fixture root and path to copied generate-command-guide.php */
    private function copyGuideFixture(): array
    {
        $root = dirname(__DIR__);
        $fixture = $this->directory.'/guide-fixture';
        mkdir($fixture.'/tools', 0777, true);
        mkdir($fixture.'/website', 0777, true);
        mkdir($fixture.'/resources/uxor', 0777, true);
        foreach ([
            'tools/generate-command-guide.php',
            'tools/PackageInstallGuide.php',
            'tools/consumer-requirements.json',
            'website/site.json',
            'OPERATIONS.md',
            'README.md',
            'CHANGELOG.md',
            'composer.json',
            'resources/uxor/index.json',
        ] as $file) {
            copy($root.'/'.$file, $fixture.'/'.$file);
        }
        if (is_file($root.'/composer.lock')) {
            copy($root.'/composer.lock', $fixture.'/composer.lock');
        }
        symlink($root.'/vendor', $fixture.'/vendor');

        return [$fixture, $fixture.'/tools/generate-command-guide.php'];
    }

    /**
     * Runs generate-reference.php on the fixture.
     *
     * @param list<string> $arguments
     *
     * @return array{int, string, string}
     */
    private function referenceScript(array $arguments): array
    {
        return $this->runProcess([
            PHP_BINARY,
            dirname(__DIR__).'/tools/generate-reference.php',
            '--source='.$this->source,
            '--output='.$this->output,
            ...$arguments,
        ]);
    }

    /**
     * @param list<string> $command
     *
     * @return array{int, string, string}
     */
    private function runProcess(array $command): array
    {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start subprocess: '.$command[0]);
        }
        $output = (string) stream_get_contents($pipes[1]);
        $error = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output, $error];
    }

    /** @param list<string> $arguments */
    private function git(array $arguments): string
    {
        [$status, $output, $error] = $this->runProcess(['git', '-C', $this->source, ...$arguments]);
        if (0 !== $status) {
            throw new RuntimeException('Fixture Git failed: '.$error);
        }

        return trim($output);
    }
}
