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
     * @param array<string, array<string, mixed>> $allComponents Optional full recipe index used to verify missing shared-code dependencies.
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
        $findings = [];
        foreach ([
            'symfony/twig-bundle',
            'symfony/ux-twig-component',
            'symfony/ux-turbo',
            'symfony/stimulus-bundle',
            'symfony/asset-mapper',
        ] as $name) {
            $package = $project['packages'][$name];
            $placement = $package['declared_in'];
            $finding = [
                'check' => 'runtime_dependency',
                'subject' => $name,
                'status' => 'require' === $placement ? 'pass' : ('require-dev' === $placement ? 'fail' : 'unknown'),
                'evidence' => [
                    'file' => 'composer.json',
                    'declared_in' => $placement,
                    'installed_version' => $package['installed_version'],
                ],
                'suggested_action' => 'require' === $placement ? null : ('require-dev' === $placement
                    ? 'Declare this application runtime dependency in require, then verify a no-dev install.'
                    : 'Check whether the selected UXor workflow uses this package or a supported alternative. Declare runtime dependencies explicitly.'),
            ];
            if ('unknown' === $finding['status']) {
                $finding['unknown_reason'] = 'custom' === $effectiveProfile && 'symfony/asset-mapper' === $name
                    ? 'manual_review' : 'prerequisite';
            }
            $findings[] = $finding;
        }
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

        $targets = $components ?: (null !== $component ? [$component] : []);
        if ([] !== $targets) {
            $directKeys = [];
            $sharedIndexByKey = [];
            $componentFindings = [];
            foreach ($targets as $target) {
                foreach ($this->wiring->findings($project, $target, $effectiveProfile, $allComponents) as $finding) {
                    if ('unknown' === $finding['status']) {
                        $finding['unknown_reason'] = 'component_runtime_verification' === $finding['check']
                            ? 'runtime_pending' : 'manual_review';
                    }
                    $key = $finding['check']."\0".$finding['subject'];
                    $requiredBy = $finding['evidence']['required_by'] ?? null;
                    if (is_string($requiredBy)) {
                        if (isset($directKeys[$key])) {
                            continue;
                        }
                        if (isset($sharedIndexByKey[$key])) {
                            $idx = $sharedIndexByKey[$key];
                            $existing = $componentFindings[$idx]['evidence']['required_by'] ?? [];
                            $list = is_array($existing) ? $existing : [$existing];
                            if (!in_array($requiredBy, $list, true)) {
                                $list[] = $requiredBy;
                                sort($list, SORT_STRING);
                                $componentFindings[$idx]['evidence']['required_by'] = $list;
                            }
                            continue;
                        }
                        $finding['evidence']['required_by'] = [$requiredBy];
                        $sharedIndexByKey[$key] = count($componentFindings);
                        $componentFindings[] = $finding;
                        continue;
                    }
                    if (isset($sharedIndexByKey[$key])) {
                        $componentFindings[$sharedIndexByKey[$key]] = $finding;
                        unset($sharedIndexByKey[$key]);
                    } else {
                        $componentFindings[] = $finding;
                    }
                    $directKeys[$key] = true;
                }
            }

            return [...$findings, ...$componentFindings];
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
