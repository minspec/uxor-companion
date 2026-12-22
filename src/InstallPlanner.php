<?php

declare(strict_types=1);

namespace Minspec\UXor;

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
    public function plan(array $project, ReferenceBundle $references, array $requested, string $assetProfile = '', ?KitSelection $selection = null): array
    {
        $requested = array_values(array_unique(array_filter(array_map('trim', $requested), static fn (string $v): bool => '' !== $v)));
        if ([] === $requested) {
            throw new \InvalidArgumentException('Provide at least one UXor recipe name to plan.');
        }

        $allComponents = $references->components();
        $effectiveProfile = '' !== $assetProfile ? $assetProfile : ($project['config']['asset_profile'] ?? 'auto');
        if (!in_array($effectiveProfile, ['auto', 'assetmapper', 'custom'], true)) {
            throw new \InvalidArgumentException('Asset profile must be auto, assetmapper, or custom.');
        }

        $selection ??= new KitSelection($project['config'], $references->metadata());
        $kitMismatch = $selection->mismatch;
        $warnings = null === $kitMismatch ? [] : [$kitMismatch['message']];

        $resolved = [];
        foreach ($requested as $name) {
            if (!isset($allComponents[$name])) {
                throw new \InvalidArgumentException(sprintf('Unknown UXor recipe "%s". Search uxor_catalog first.', $name));
            }
            $resolved[$name] = true;
            foreach (RecipeDependencies::recipes($name, $allComponents) as $dep) {
                $resolved[$dep] = true;
            }
        }
        $allNames = array_keys($resolved);
        sort($allNames, SORT_STRING);
        $depsOf = [];
        foreach ($allNames as $name) {
            $depsOf[$name] = RecipeDependencies::recipes($name, $allComponents);
        }
        $transitive = array_values(array_diff($allNames, $requested));

        $alreadyPresent = [];
        $review = [];
        $differences = [];
        $compare = null === $kitMismatch && $this->wiring->usesAssetMapper($project, $effectiveProfile);
        foreach ($allNames as $name) {
            $files = $this->wiring->recipePresence($project, $allComponents[$name], $compare ? $name : null);
            array_push($differences, ...$files['different']);
            if ([] === $files['unknown'] && [] === $files['missing'] && [] !== $files['present']) {
                $alreadyPresent[] = $name;
            } elseif ([] !== $files['present'] || [] !== $files['unknown']) {
                $review[$name] = $files;
            }
        }
        $missingRecipes = array_values(array_diff($allNames, $alreadyPresent));
        $toInstall = array_values(array_diff($requested, $alreadyPresent));

        // Cover every missing resolved dependency, including missing dependencies of already-present requested recipes.
        // Never re-add already-present recipes when everything is installed, so customized app files are not overwritten.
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

        // Merge Composer & Importmap dependencies across the full resolved graph without dropping version constraints.
        $composerConstraints = RecipeDependencies::composer(array_intersect_key($allComponents, $resolved));
        $importmapRequired = [];
        $stylesheetsRequired = [];
        $iconsNeeded = false;
        foreach ($allNames as $name) {
            $component = $allComponents[$name];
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
        $composerRequired = [];
        foreach ($composerConstraints as $pkg => $constraints) {
            $composerRequired[$pkg] = [] !== $constraints ? $pkg.':'.$constraints[0] : $pkg;
        }
        $importmapList = array_keys($importmapRequired);
        sort($importmapList, SORT_STRING);
        $stylesheetList = array_keys($stylesheetsRequired);
        usort($stylesheetList, static function (string $a, string $b): int {
            if ('uxor.css' === $a && 'uxor.css' !== $b) {
                return -1;
            }
            if ('uxor.css' === $b && 'uxor.css' !== $a) {
                return 1;
            }

            return strcmp($a, $b);
        });

        $packages = ComposerRequirements::fromProject($project);
        $missingComposer = [];
        $misplacedComposer = [];
        $incompatibleComposer = [];
        $unverifiedComposer = [];
        foreach ($composerConstraints as $pkg => $constraints) {
            $package = $packages->package($pkg);
            if ('require-dev' === $package['declared_in']) {
                $misplacedComposer[] = $pkg;
                $warnings[] = sprintf('%s is required at runtime but declared in require-dev. Verify a production install.', $pkg);
                continue;
            }
            if (null === $package['declared_in']) {
                $missingComposer[] = $composerRequired[$pkg];
                continue;
            }
            $issues = $packages->issues($pkg, $constraints);
            array_push($incompatibleComposer, ...$issues['incompatible']);
            array_push($unverifiedComposer, ...$issues['unverified']);
        }
        foreach ($incompatibleComposer as $conflict) {
            $warnings[] = $conflict['reason'];
        }

        $paths = $project['config']['paths'] ?? [
            'importmap' => 'importmap.php',
            'styles_dir' => 'assets/styles',
            'app_stylesheet' => 'assets/styles/app.css',
            'console' => 'bin/console',
        ];
        $stylesDir = is_string($paths['styles_dir'] ?? null) && '' !== $paths['styles_dir'] ? $paths['styles_dir'] : 'assets/styles';
        $appStylesheet = is_string($paths['app_stylesheet'] ?? null) && '' !== $paths['app_stylesheet'] ? $paths['app_stylesheet'] : 'assets/styles/app.css';
        $consoleArg = $selection->consoleArg;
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
        $stylesheetChecked = 'custom' !== $effectiveProfile && is_file($project['root'].'/'.$appStylesheet);
        foreach ($stylesheetList as $filename) {
            $relImport = ComponentWiring::relativeStylesheetPath($appStylesheet, $stylesDir, $filename);
            $importDirective = sprintf('@import "%s";', $relImport);
            if ($stylesheetChecked) {
                if (true !== $this->wiring->hasStylesheetImport($project['root'], $appStylesheet, $filename, $stylesDir)) {
                    $missingCssImports[] = $importDirective;
                }
            } else {
                $unverifiedCssImports[] = $importDirective;
            }
        }

        $installCommands = [];
        foreach ($installTargets as $target) {
            $affected = array_intersect([$target, ...$depsOf[$target]], array_keys($review));
            if ([] !== $affected) {
                $warnings[] = sprintf('Withheld ux:install for %s. Review existing files in %s before restoring missing files.', $target, implode(', ', $affected));
            } elseif (null !== $selection->kit['ref']) {
                $installCommands[] = $selection->installCommand($target);
            }
        }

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
            'Copied paths and differences from the kit reference cannot establish file origin or intent.',
        ];
        if ('custom' === $effectiveProfile || [] !== $unverifiedImportmap || [] !== $unverifiedCssImports) {
            $limitations[] = 'Asset pipeline requirements were not checked against importmap.php or app.css; verify required browser packages and stylesheets in your configured asset pipeline.';
        }
        if (null === $selection->kit['ref'] && [] !== $installTargets) {
            $limitations[] = 'ux:install commands were withheld because extra.uxor.kit-source points outside the bundled kit without an explicit extra.uxor.kit-ref.';
        }
        if ([] !== $unverifiedComposer) {
            $limitations[] = 'One or more declared Composer constraints could not be verified without composer.lock or vendor/composer/installed.json.';
        }

        $status = (null !== $kitMismatch || [] !== $incompatibleComposer || [] !== $misplacedComposer || [] !== $review) ? 'incomplete' : 'completed';

        return [
            'status' => $status,
            'summary' => sprintf(
                'Planned %d requested recipe(s) (%d total with transitive dependencies; %d to install, %d missing Composer, %d incompatible Composer, %d missing importmap, %d missing CSS imports%s%s%s).',
                count($requested),
                count($allNames),
                count($installTargets),
                count($missingComposer),
                count($incompatibleComposer),
                count($missingImportmap),
                count($missingCssImports),
                ([] !== $unverifiedImportmap || [] !== $unverifiedCssImports)
                    ? sprintf(', %d unverified browser package(s), %d unverified CSS import(s)', count($unverifiedImportmap), count($unverifiedCssImports))
                    : '',
                [] !== $review ? sprintf(', %d recipes need file review', count($review)) : '',
                null !== $kitMismatch ? ', kit source/revision mismatch' : '',
            ),
            'project' => ['root' => $project['root'], 'asset_profile' => $effectiveProfile],
            'kit' => $selection->kit,
            'kit_mismatch' => $kitMismatch,
            'warnings' => $warnings,
            'requested_recipes' => $requested,
            'transitive_dependencies' => $transitive,
            'all_recipes' => $allNames,
            'already_present_heuristic' => $alreadyPresent,
            'missing_recipes_heuristic' => $missingRecipes,
            'install_targets' => $installTargets,
            'files_for_review' => $review,
            'local_differences' => $differences,
            'twig_components' => $twigComponents,
            'dependencies' => [
                'composer_required' => array_values($composerRequired),
                'composer_missing' => $missingComposer,
                'composer_in_require_dev' => $misplacedComposer,
                'composer_incompatible' => $incompatibleComposer,
                'composer_unverified' => $unverifiedComposer,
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
}
