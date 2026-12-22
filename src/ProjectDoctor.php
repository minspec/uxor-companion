<?php

declare(strict_types=1);

namespace Minspec\UXor;

final class ProjectDoctor
{
    public function __construct(private readonly ComponentWiring $wiring = new ComponentWiring())
    {
    }

    /**
     * @param list<array<string, mixed>>|null     $components    Detected component entries, or null if detection was not requested.
     * @param array<string, array<string, mixed>> $allComponents Full recipe index for transitive wiring and package checks.
     */
    public function findings(array $project, ?array $component = null, string $assetProfile = '', ?array $components = null, array $allComponents = []): array
    {
        $effectiveProfile = '' !== $assetProfile ? $assetProfile : ($project['config']['asset_profile'] ?? 'auto');
        $paths = $project['config']['paths'] ?? [
            'bootstrap_js' => Config::DEFAULT_BOOTSTRAP_JS,
            'controllers_json' => 'assets/controllers.json',
            'app_stylesheet' => 'assets/styles/app.css',
            'console' => 'bin/console',
        ];
        $targets = array_column($components ?? (null === $component ? [] : [$component]), null, 'name');
        ksort($targets, SORT_STRING);
        $allComponents = $targets + $allComponents;
        $recipes = $targets;
        $requiredBy = [];
        $packageConsumers = [];
        foreach ($targets as $name => $target) {
            $family = [$target];
            foreach (RecipeDependencies::recipes($name, $allComponents) as $dep) {
                if (!isset($allComponents[$dep])) {
                    continue;
                }
                $recipes[$dep] ??= ['name' => $dep] + $allComponents[$dep];
                $requiredBy[$dep][] = $name;
                $family[] = $recipes[$dep];
            }
            foreach (RecipeDependencies::composer($family) as $package => $_) {
                $packageConsumers[$package][] = $name;
            }
        }

        $findings = $this->runtimeFindings($project, $effectiveProfile, $recipes, $packageConsumers);
        foreach (['bootstrap_js', 'controllers_json', 'app_stylesheet', 'console'] as $key) {
            $path = $paths[$key];
            if ('bootstrap_js' === $key && null === $path) {
                $ambiguous = array_any(Config::STIMULUS_BOOTSTRAPS, static fn (string $file): bool => $project['configuration'][$file]);
                $findings[] = [
                    'check' => 'setup_file',
                    'subject' => 'Stimulus bootstrap',
                    'status' => 'unknown',
                    'unknown_reason' => $ambiguous ? 'manual_review' : 'prerequisite',
                    'evidence' => ['candidates' => Config::STIMULUS_BOOTSTRAPS, 'ambiguous' => $ambiguous],
                    'suggested_action' => $ambiguous
                        ? 'Both Stimulus bootstraps exist. Set extra.uxor.paths.bootstrap-js to the file imported by the application entrypoint.'
                        : 'No conventional Stimulus bootstrap found. Check the Flex recipe or set extra.uxor.paths.bootstrap-js.',
                ];
                continue;
            }
            $present = $project['configuration'][$path] ?? false;
            $finding = [
                'check' => 'setup_file',
                'subject' => $path,
                'status' => $present ? 'pass' : 'unknown',
                'evidence' => ['file' => $path, 'exists' => $present],
                'suggested_action' => $present ? null : ('bootstrap_js' === $key
                    ? 'Check the Stimulus file or correct extra.uxor.paths.bootstrap-js.'
                    : 'Read uxor://reference/INSTALL.md or configure extra.uxor.paths for this application.'),
            ];
            if (!$present) {
                $finding['unknown_reason'] = 'custom' === $effectiveProfile && 'console' !== $key
                    ? 'manual_review' : 'prerequisite';
            }
            $findings[] = $finding;
        }

        if ([] !== $targets) {
            $checks = [];
            foreach ($recipes as $name => $recipe) {
                foreach ($this->wiring->findings($project, $recipe, $effectiveProfile) as $finding) {
                    $runtime = 'component_runtime_verification' === $finding['check'];
                    if ($runtime && !isset($targets[$name])) {
                        // Only selected or detected recipes need a separate browser verification.
                        continue;
                    }
                    if ('unknown' === $finding['status']) {
                        $finding['unknown_reason'] = $runtime ? 'runtime_pending' : 'manual_review';
                    }
                    $key = $finding['check']."\0".$finding['subject'];
                    if (!$runtime && 'pass' !== $finding['status'] && isset($requiredBy[$name])) {
                        $finding['evidence']['recipe'] = $name;
                        $finding['evidence']['required_by'] = $requiredBy[$name];
                    }
                    $checks[$key] ??= $finding;
                }
            }

            return [...$findings, ...array_values($checks)];
        }

        $findings[] = [
            'check' => 'component_wiring',
            'subject' => 'installed UXor components',
            'status' => 'unknown',
            'unknown_reason' => 'not_applicable',
            'evidence' => ['files_sampled' => count($project['component_evidence']['files']), 'application_executed' => false],
            'suggested_action' => null === $components
                ? 'Select a component with --component or pass --all-installed for static wiring checks.'
                : 'No recipes detected. Install a recipe or select a known recipe with --component to check a custom layout.',
        ];

        return $findings;
    }

    private function runtimeFindings(array $project, string $profile, array $recipes, array $packageConsumers): array
    {
        $base = array_fill_keys([
            'symfony/twig-bundle',
            'symfony/ux-twig-component',
            'symfony/ux-turbo',
            'symfony/stimulus-bundle',
            'symfony/asset-mapper',
        ], []);
        $requirements = RecipeDependencies::composer($recipes);
        $packages = ComposerRequirements::fromProject($project);
        $findings = [];
        foreach (array_replace($base, $requirements) as $name => $constraints) {
            $package = $packages->package($name);
            $placement = $package['declared_in'];
            $lockedIn = $packages->lockedIn($name);
            $required = isset($requirements[$name]);
            $issues = $packages->issues($name, $constraints);
            $evidence = ['file' => 'composer.json', ...$package, 'locked_in' => $lockedIn];
            if ($required) {
                $evidence['required_constraints'] = $constraints;
            }

            $status = 'pass';
            $action = null;
            $unknownReason = 'manual_review';
            if ('require-dev' === $placement || ($required && 'packages-dev' === $lockedIn)) {
                $status = 'fail';
                $action = 'Declare this runtime dependency in require and verify a clean no-dev install.';
            } elseif ([] !== $issues['incompatible']) {
                $status = 'fail';
                $action = $issues['incompatible'][0]['reason'].' Align the application dependency and lock file with the selected recipes.';
            } elseif (null === $placement && (!$required || 'packages' !== $lockedIn)) {
                if ($required && $packages->hasLock) {
                    $status = 'fail';
                    $action = 'The runtime dependency is absent from the production lock. Check the recipe requirements and add it to require.';
                } else {
                    $status = 'unknown';
                    $unknownReason = 'custom' === $profile && 'symfony/asset-mapper' === $name ? 'manual_review' : 'prerequisite';
                    $action = 'Check whether this runtime dependency is available in production. Declare it explicitly when needed.';
                }
            } elseif ($required && $packages->hasLock && null === $lockedIn) {
                $status = 'unknown';
                $action = 'The declared package is missing from the lock file. Check the application lock and verify a clean no-dev install.';
            } elseif ($required && $packages->hasInstalledMetadata && null === $package['installed_version']) {
                $status = 'unknown';
                $action = 'The package is missing from installed metadata. Check the vendor directory and verify the runtime installation.';
            } elseif ([] !== $issues['unverified']) {
                $status = 'unknown';
                $action = $issues['unverified'][0]['reason'];
            }
            if ($required && 'pass' !== $status) {
                $evidence['required_by'] = $packageConsumers[$name];
            }
            $finding = [
                'check' => 'runtime_dependency',
                'subject' => $name,
                'status' => $status,
                'evidence' => $evidence,
                'suggested_action' => $action,
            ];
            if ('unknown' === $status) {
                $finding['unknown_reason'] = $unknownReason;
            }
            $findings[] = $finding;
        }

        return $findings;
    }

    /**
     * @param array<string, array<string, mixed>> $allComponents
     *
     * @return list<string>
     */
    public function detectInstalledRecipes(array $project, array $allComponents): array
    {
        return $this->wiring->detectInstalledRecipes($project, $allComponents, true);
    }
}
