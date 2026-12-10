<?php

declare(strict_types=1);

namespace Xormania\UXor;

final class ProjectDoctor
{
    public function __construct(private readonly ComponentWiring $wiring = new ComponentWiring())
    {
    }

    /**
     * @param list<array<string, mixed>> $components Zero, one, or multiple resolved component entries to check.
     */
    public function findings(array $project, ?array $component = null, string $assetProfile = '', array $components = []): array
    {
        $effectiveProfile = '' !== $assetProfile ? $assetProfile : ($project['config']['asset_profile'] ?? 'auto');
        $paths = $project['config']['paths'] ?? [
            'bootstrap_js' => 'assets/bootstrap.js',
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
            $findings[] = [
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
                    : 'Check whether the selected UXor workflow uses this package or a supported alternative; declare runtime dependencies explicitly.'),
            ];
        }
        foreach ([
            $paths['bootstrap_js'],
            $paths['controllers_json'],
            $paths['app_stylesheet'],
            $paths['console'],
        ] as $path) {
            $present = $project['configuration'][$path] ?? false;
            $findings[] = [
                'check' => 'setup_file',
                'subject' => $path,
                'status' => $present ? 'pass' : 'unknown',
                'evidence' => ['file' => $path, 'exists' => $present],
                'suggested_action' => $present ? null : 'Read uxor://reference/INSTALL.md or configure extra.uxor.paths for this application.',
            ];
        }

        $targets = [] !== $components ? $components : (null !== $component ? [$component] : []);
        if ([] !== $targets) {
            foreach ($targets as $target) {
                $findings = [...$findings, ...$this->wiring->findings($project, $target, $effectiveProfile)];
            }

            return $findings;
        }

        $findings[] = [
            'check' => 'component_wiring',
            'subject' => 'installed UXor components',
            'status' => 'unknown',
            'evidence' => ['files_sampled' => count($project['component_evidence']['files']), 'application_executed' => false],
            'suggested_action' => 'Select a component with --component (or pass --all-installed) for documented static wiring checks, read its README, then verify the actual application workflow.',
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
