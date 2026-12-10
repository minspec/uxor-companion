<?php

declare(strict_types=1);

namespace Xormania\UXor;

/**
 * Read-only installation planner: resolves the transitive recipe graph for one or more requested UXor
 * recipes/blocks and diffs their requirements against the bound Symfony project without mutating files
 * or booting application PHP.
 */
final class InstallPlanner
{
    public function __construct(private readonly ComponentWiring $wiring = new ComponentWiring())
    {
    }

    /**
     * @param list<string> $requested
     */
    public function plan(array $project, ReferenceBundle $references, array $requested, string $assetProfile = ''): array
    {
        $requested = array_values(array_unique(array_filter(array_map('trim', $requested), static fn (string $v): bool => '' !== $v)));
        if ([] === $requested) {
            throw new \InvalidArgumentException('Provide at least one UXor recipe name to plan.');
        }

        $allComponents = $references->components();
        $meta = $references->metadata();
        $ref = (string) $meta['ref'];
        $repository = (string) $meta['repository'];
        $effectiveProfile = '' !== $assetProfile ? $assetProfile : ($project['config']['asset_profile'] ?? 'auto');
        if (!in_array($effectiveProfile, ['auto', 'assetmapper', 'custom'], true)) {
            throw new \InvalidArgumentException('Asset profile must be auto, assetmapper, or custom.');
        }

        $resolved = [];
        foreach ($requested as $name) {
            if (!isset($allComponents[$name])) {
                throw new \InvalidArgumentException(sprintf('Unknown UXor recipe "%s". Search uxor_catalog first.', $name));
            }
            $resolved[$name] = true;
            foreach ($allComponents[$name]['resolved_dependencies']['recipes'] ?? $this->walkRecipeDeps($name, $allComponents) as $dep) {
                $resolved[$dep] = true;
            }
        }
        $allNames = array_keys($resolved);
        sort($allNames, SORT_STRING);
        $depsOf = [];
        foreach ($allNames as $name) {
            $depsOf[$name] = $allComponents[$name]['resolved_dependencies']['recipes'] ?? $this->walkRecipeDeps($name, $allComponents);
        }
        $transitive = array_values(array_diff($allNames, $requested));

        $detected = $this->wiring->detectInstalledRecipes($project, array_intersect_key($allComponents, $resolved));
        $alreadyPresent = array_values(array_intersect($allNames, $detected));
        $missingRecipes = array_values(array_diff($allNames, $alreadyPresent));
        $toInstall = array_values(array_diff($requested, $alreadyPresent));

        // Cover every missing resolved dependency, including missing dependencies of already-present requested recipes.
        $covered = [];
        foreach ($toInstall as $target) {
            $covered[$target] = true;
            foreach ($depsOf[$target] as $dep) {
                $covered[$dep] = true;
            }
        }
        $uncoveredMissing = array_values(array_filter(
            $missingRecipes,
            static fn (string $name): bool => !isset($covered[$name]),
        ));
        $extraTargets = [];
        foreach ($uncoveredMissing as $candidate) {
            $coveredByOther = false;
            foreach ($uncoveredMissing as $other) {
                if ($other !== $candidate
                    && in_array($candidate, $depsOf[$other], true)
                    && !in_array($other, $depsOf[$candidate], true)) {
                    $coveredByOther = true;
                    break;
                }
            }
            if (!$coveredByOther) {
                $extraTargets[] = $candidate;
            }
        }
        sort($extraTargets, SORT_STRING);
        $installTargets = array_values(array_unique([...$toInstall, ...$extraTargets]));
        if ([] === $installTargets) {
            $installTargets = $requested;
        }

        // Merge Composer & Importmap dependencies across the full resolved graph.
        $composerRequired = [];
        $importmapRequired = [];
        $stylesheetsRequired = [];
        $iconsNeeded = false;
        foreach ($allNames as $name) {
            $component = $allComponents[$name];
            foreach ($component['manifest']['dependencies']['composer'] ?? [] as $spec) {
                [$pkg] = explode(':', (string) $spec, 2);
                $composerRequired[$pkg] = (string) $spec;
            }
            foreach ($component['manifest']['dependencies']['importmap'] ?? [] as $pkg) {
                $importmapRequired[(string) $pkg] = true;
            }
            foreach ($component['interaction']['stylesheets'] ?? [] as $sheet) {
                $stylesheetsRequired[basename((string) $sheet)] = true;
            }
            if (in_array('icons', $component['interaction']['capabilities'] ?? [], true)) {
                $iconsNeeded = true;
            }
        }
        ksort($composerRequired, SORT_STRING);
        $importmapList = array_keys($importmapRequired);
        sort($importmapList, SORT_STRING);
        $stylesheetList = array_keys($stylesheetsRequired);
        sort($stylesheetList, SORT_STRING);

        $projectComposer = $this->readComposerRequire($project['root']);
        $missingComposer = [];
        $misplacedComposer = [];
        foreach ($composerRequired as $pkg => $spec) {
            if (isset($projectComposer['require'][$pkg])) {
                continue;
            }
            if (isset($projectComposer['require-dev'][$pkg])) {
                $misplacedComposer[] = $pkg;
            } else {
                $missingComposer[] = $spec;
            }
        }

        $paths = $project['config']['paths'] ?? [
            'importmap' => 'importmap.php',
            'app_stylesheet' => 'assets/styles/app.css',
            'console' => 'bin/console',
        ];
        $rawConsole = is_string($paths['console'] ?? null) && '' !== $paths['console'] ? $paths['console'] : 'bin/console';
        $console = ProjectPath::relative($rawConsole);
        if (str_starts_with(ltrim($console), '-')) {
            $console = './'.$console;
        }
        $consoleArg = 1 === preg_match('/^[A-Za-z0-9._\/-]+$/D', $console) ? $console : escapeshellarg($console);
        $missingImportmap = [];
        $unverifiedImportmap = [];
        $importmapChecked = 'custom' !== $effectiveProfile && is_file($project['root'].'/'.$paths['importmap']);
        if ($importmapChecked) {
            foreach ($importmapList as $pkg) {
                if (false === $this->wiring->hasImportmapKey($project['root'], $paths['importmap'], $pkg)) {
                    $missingImportmap[] = $pkg;
                }
            }
        } else {
            $unverifiedImportmap = $importmapList;
        }

        $missingCssImports = [];
        $unverifiedCssImports = [];
        $stylesheetChecked = 'custom' !== $effectiveProfile && is_file($project['root'].'/'.$paths['app_stylesheet']);
        if ($stylesheetChecked) {
            foreach ($stylesheetList as $filename) {
                if (true !== $this->wiring->hasStylesheetImport($project['root'], $paths['app_stylesheet'], $filename)) {
                    $missingCssImports[] = sprintf('@import "./%s";', $filename);
                }
            }
        } else {
            foreach ($stylesheetList as $filename) {
                $unverifiedCssImports[] = sprintf('@import "./%s";', $filename);
            }
        }

        $installCommands = array_map(
            static fn (string $recipe): string => sprintf('php %s ux:install %s --kit=%s:%s', $consoleArg, $recipe, $repository, $ref),
            $installTargets,
        );

        $twigComponents = [];
        foreach ($requested as $name) {
            $planEntry = [
                'type' => (string) ($allComponents[$name]['type'] ?? ($allComponents[$name]['manifest']['type'] ?? 'component')),
                'components' => array_values(array_map(
                    static fn (array $tc): string => '<twig:'.($tc['name'] ?? '').'>',
                    is_array($allComponents[$name]['twig_components'] ?? null) ? $allComponents[$name]['twig_components'] : [],
                )),
                'reference_uri' => 'uxor://reference/'.$allComponents[$name]['documentation'],
            ];
            if (is_array($allComponents[$name]['app_templates'] ?? null) && [] !== $allComponents[$name]['app_templates']) {
                $planEntry['app_templates'] = $allComponents[$name]['app_templates'];
            }
            $twigComponents[$name] = $planEntry;
        }

        $commands = [];
        if ([] !== $missingComposer) {
            $commands[] = 'composer require '.implode(' ', array_map(static fn (string $s): string => escapeshellarg($s), $missingComposer));
        }
        $commands = [...$commands, ...$installCommands];
        if ([] !== $missingImportmap) {
            $commands[] = sprintf('php %s importmap:require %s', $consoleArg, implode(' ', array_map(static fn (string $s): string => escapeshellarg($s), $missingImportmap)));
        }
        if ($iconsNeeded) {
            $commands[] = sprintf('php %s ux:icons:lock', $consoleArg);
        }

        $limitations = [
            'Read-only static plan: no files were modified and no application PHP was booted.',
            'Recipe presence is inferred from expected copied file paths and does not establish source version or local customizations.',
        ];
        if ('custom' === $effectiveProfile || [] !== $unverifiedImportmap || [] !== $unverifiedCssImports) {
            $limitations[] = 'Asset pipeline requirements were not checked against importmap.php or app.css; verify required browser packages and stylesheets in your configured asset pipeline.';
        }

        return [
            'summary' => sprintf(
                'Planned %d requested recipe(s) (%d total with transitive dependencies; %d missing Composer, %d missing importmap, %d missing CSS imports%s).',
                count($requested),
                count($allNames),
                count($missingComposer),
                count($missingImportmap),
                count($missingCssImports),
                ([] !== $unverifiedImportmap || [] !== $unverifiedCssImports)
                    ? sprintf(', %d unverified browser package(s), %d unverified CSS import(s)', count($unverifiedImportmap), count($unverifiedCssImports))
                    : '',
            ),
            'project' => ['root' => $project['root'], 'asset_profile' => $effectiveProfile],
            'kit' => ['repository' => $repository, 'ref' => $ref],
            'requested_recipes' => $requested,
            'transitive_dependencies' => $transitive,
            'all_recipes' => $allNames,
            'already_present_heuristic' => $alreadyPresent,
            'missing_recipes_heuristic' => $missingRecipes,
            'twig_components' => $twigComponents,
            'dependencies' => [
                'composer_required' => array_values($composerRequired),
                'composer_missing' => $missingComposer,
                'composer_in_require_dev' => $misplacedComposer,
                'importmap_required' => $importmapList,
                'importmap_missing' => $missingImportmap,
                'importmap_unverified' => $unverifiedImportmap,
                'importmap_checked' => $importmapChecked,
                'stylesheet_imports_missing' => $missingCssImports,
                'stylesheet_imports_unverified' => $unverifiedCssImports,
                'stylesheet_imports_checked' => $stylesheetChecked,
                'icons_lock_recommended' => $iconsNeeded,
            ],
            'commands' => $commands,
            'limitations' => $limitations,
        ];
    }

    /** @param array<string, array<string, mixed>> $components */
    private function walkRecipeDeps(string $rootName, array $components): array
    {
        $visited = [];
        $queue = array_values($components[$rootName]['manifest']['dependencies']['recipe'] ?? []);
        while ([] !== $queue) {
            $dep = array_shift($queue);
            if ($dep === $rootName || isset($visited[$dep])) {
                continue;
            }
            $visited[$dep] = true;
            foreach ($components[$dep]['manifest']['dependencies']['recipe'] ?? [] as $next) {
                if (!isset($visited[$next])) {
                    $queue[] = $next;
                }
            }
        }
        $list = array_keys($visited);
        sort($list, SORT_STRING);

        return $list;
    }

    /** @return array{require: array<string, string>, require-dev: array<string, string>} */
    private function readComposerRequire(string $root): array
    {
        $path = $root.'/composer.json';
        if (!is_file($path) || !is_readable($path)) {
            return ['require' => [], 'require-dev' => []];
        }
        try {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['require' => [], 'require-dev' => []];
        }

        return [
            'require' => is_array($decoded['require'] ?? null) ? $decoded['require'] : [],
            'require-dev' => is_array($decoded['require-dev'] ?? null) ? $decoded['require-dev'] : [],
        ];
    }
}
