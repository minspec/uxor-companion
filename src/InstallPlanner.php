<?php

declare(strict_types=1);

namespace Minspec\UXor;

use Composer\Semver\Intervals;
use Composer\Semver\Semver;
use Composer\Semver\VersionParser;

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
        $bundledRef = (string) $meta['ref'];
        $bundledRepository = rtrim((string) $meta['repository'], '/');
        $effectiveProfile = '' !== $assetProfile ? $assetProfile : ($project['config']['asset_profile'] ?? 'auto');
        if (!in_array($effectiveProfile, ['auto', 'assetmapper', 'custom'], true)) {
            throw new \InvalidArgumentException('Asset profile must be auto, assetmapper, or custom.');
        }

        // Preserve the application's configured kit-source / kit-ref and expose any mismatch against the bundled reference.
        $configuredSourceRaw = is_string($project['config']['kit_source'] ?? null) && '' !== trim($project['config']['kit_source'])
            ? trim($project['config']['kit_source'])
            : $bundledRepository;
        $configuredRefOption = is_string($project['config']['kit_ref'] ?? null) && '' !== trim($project['config']['kit_ref'])
            ? trim($project['config']['kit_ref'])
            : null;
        [$parsedRepo, $inlineRef] = self::parseKitSource($configuredSourceRaw);
        $effectiveRepository = rtrim($parsedRepo, '/');
        $explicitRef = $configuredRefOption ?? $inlineRef;
        $sourceMismatch = $effectiveRepository !== $bundledRepository
            && $effectiveRepository !== rtrim(Config::DEFAULT_KIT_SOURCE, '/');
        $refMismatch = null !== $explicitRef && $explicitRef !== $bundledRef;
        $effectiveRef = $sourceMismatch ? $explicitRef : ($explicitRef ?? $bundledRef);

        $warnings = [];
        $kitMismatch = null;
        if ($sourceMismatch || $refMismatch) {
            $mismatchType = $sourceMismatch && $refMismatch
                ? 'source_and_ref_mismatch'
                : ($sourceMismatch ? 'source_mismatch' : 'ref_mismatch');
            $mismatchMessage = $sourceMismatch
                ? (null === $effectiveRef
                    ? sprintf(
                        'Configured extra.uxor.kit-source (%s) differs from the bundled UXor reference (%s:%s) and no extra.uxor.kit-ref is configured. Set extra.uxor.kit-ref (or append :<ref> to kit-source) and verify recipe dependencies against your configured kit before installing.',
                        $effectiveRepository,
                        $bundledRepository,
                        $bundledRef,
                    )
                    : sprintf(
                        'Configured extra.uxor.kit-source (%s:%s) differs from the bundled UXor reference (%s:%s). Emitted commands preserve your configured kit, while dependencies and file metadata were computed from the bundled reference.',
                        $effectiveRepository,
                        $effectiveRef,
                        $bundledRepository,
                        $bundledRef,
                    ))
                : sprintf(
                    'Configured extra.uxor.kit-ref (%s) differs from the bundled UXor reference (%s). Emitted commands preserve your configured revision, while dependencies and file metadata were computed from bundled %s.',
                    $effectiveRef,
                    $bundledRef,
                    $bundledRef,
                );
            $kitMismatch = [
                'type' => $mismatchType,
                'configured_source' => $configuredSourceRaw,
                'configured_ref' => $explicitRef,
                'bundled_repository' => $bundledRepository,
                'bundled_ref' => $bundledRef,
                'message' => $mismatchMessage,
            ];
            $warnings[] = $mismatchMessage;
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
        /** @var array<string, list<string>> $composerConstraints */
        $composerConstraints = [];
        $importmapRequired = [];
        $stylesheetsRequired = [];
        $iconsNeeded = false;
        foreach ($allNames as $name) {
            $component = $allComponents[$name];
            foreach ($component['manifest']['dependencies']['composer'] ?? [] as $spec) {
                $parts = explode(':', (string) $spec, 2);
                $pkg = $parts[0];
                $constraint = trim($parts[1] ?? '');
                $composerConstraints[$pkg] ??= [];
                if ('' !== $constraint && !in_array($constraint, $composerConstraints[$pkg], true)) {
                    $composerConstraints[$pkg][] = $constraint;
                }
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
        ksort($composerConstraints, SORT_STRING);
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

        $vendorDir = is_string($project['vendor_directory'] ?? null) && '' !== $project['vendor_directory']
            ? $project['vendor_directory']
            : 'vendor';
        $projectComposer = $this->readProjectComposerMetadata($project['root'], $vendorDir);
        $versionParser = new VersionParser();
        $missingComposer = [];
        $misplacedComposer = [];
        $incompatibleComposer = [];
        $unverifiedComposer = [];
        foreach ($composerConstraints as $pkg => $constraints) {
            if (!isset($projectComposer['require'][$pkg])) {
                if (isset($projectComposer['require-dev'][$pkg])) {
                    $misplacedComposer[] = $pkg;
                } else {
                    $missingComposer[] = $composerRequired[$pkg];
                }
                continue;
            }

            $declared = (string) $projectComposer['require'][$pkg];
            $resolvedVersion = $projectComposer['installed'][$pkg] ?? $projectComposer['locked'][$pkg] ?? null;
            foreach ($constraints as $reqConstraint) {
                try {
                    $requiredObj = $versionParser->parseConstraints($reqConstraint);
                } catch (\UnexpectedValueException) {
                    $unverifiedComposer[] = [
                        'package' => $pkg,
                        'required' => $reqConstraint,
                        'declared' => $declared,
                        'resolved_version' => $resolvedVersion,
                        'reason' => sprintf('Could not parse recipe constraint "%s".', $reqConstraint),
                    ];
                    continue;
                }

                $recordedIncompatible = false;
                $resolvedVerified = false;
                if (null !== $resolvedVersion) {
                    try {
                        if (!Semver::satisfies($resolvedVersion, $reqConstraint)) {
                            $incompatibleComposer[] = [
                                'package' => $pkg,
                                'required' => $reqConstraint,
                                'declared' => $declared,
                                'resolved_version' => $resolvedVersion,
                                'reason' => sprintf('Installed/locked %s (%s) does not satisfy required constraint "%s".', $pkg, $resolvedVersion, $reqConstraint),
                            ];
                            $recordedIncompatible = true;
                        } else {
                            $resolvedVerified = true;
                        }
                    } catch (\UnexpectedValueException) {
                        // Fall through to declared constraint comparison.
                    }
                }

                try {
                    $declaredObj = $versionParser->parseConstraints($declared);
                    if (!$requiredObj->matches($declaredObj)) {
                        if (!$recordedIncompatible) {
                            $incompatibleComposer[] = [
                                'package' => $pkg,
                                'required' => $reqConstraint,
                                'declared' => $declared,
                                'resolved_version' => $resolvedVersion,
                                'reason' => sprintf('Declared require constraint "%s" for %s cannot satisfy required "%s".', $declared, $pkg, $reqConstraint),
                            ];
                        }
                    } elseif (!$recordedIncompatible && !$resolvedVerified && !Intervals::isSubsetOf($declaredObj, $requiredObj)) {
                        $unverifiedComposer[] = [
                            'package' => $pkg,
                            'required' => $reqConstraint,
                            'declared' => $declared,
                            'resolved_version' => $resolvedVersion,
                            'reason' => sprintf('Declared constraint "%s" for %s permits versions outside "%s" and no installed/locked version was available to verify.', $declared, $pkg, $reqConstraint),
                        ];
                    }
                } catch (\UnexpectedValueException) {
                    if (!$recordedIncompatible && !$resolvedVerified) {
                        $unverifiedComposer[] = [
                            'package' => $pkg,
                            'required' => $reqConstraint,
                            'declared' => $declared,
                            'resolved_version' => $resolvedVersion,
                            'reason' => sprintf('Could not statically verify declared constraint "%s" for %s against required "%s".', $declared, $pkg, $reqConstraint),
                        ];
                    }
                }
            }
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
        if ([] !== $installTargets && !($sourceMismatch && null === $effectiveRef)) {
            $kitSpec = $effectiveRepository.':'.$effectiveRef;
            $kitFlag = (1 === preg_match('/^[A-Za-z0-9._:\/-]+$/D', $kitSpec) && !str_starts_with($kitSpec, '-'))
                ? '--kit='.$kitSpec
                : escapeshellarg('--kit='.$kitSpec);
            $installCommands = array_map(
                static fn (string $recipe): string => sprintf('php %s ux:install %s %s', $consoleArg, $recipe, $kitFlag),
                $installTargets,
            );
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
            'Recipe presence is inferred from expected copied file paths and does not establish source version or local customizations.',
        ];
        if ('custom' === $effectiveProfile || [] !== $unverifiedImportmap || [] !== $unverifiedCssImports) {
            $limitations[] = 'Asset pipeline requirements were not checked against importmap.php or app.css; verify required browser packages and stylesheets in your configured asset pipeline.';
        }
        if ($sourceMismatch && null === $effectiveRef && [] !== $installTargets) {
            $limitations[] = 'ux:install commands were withheld because extra.uxor.kit-source points outside the bundled kit without an explicit extra.uxor.kit-ref.';
        }
        if ([] !== $unverifiedComposer) {
            $limitations[] = 'One or more declared Composer constraints could not be verified without composer.lock or vendor/composer/installed.json.';
        }

        $status = (null !== $kitMismatch || [] !== $incompatibleComposer) ? 'incomplete' : 'completed';

        return [
            'status' => $status,
            'summary' => sprintf(
                'Planned %d requested recipe(s) (%d total with transitive dependencies; %d to install, %d missing Composer, %d incompatible Composer, %d missing importmap, %d missing CSS imports%s%s).',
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
                null !== $kitMismatch ? ', kit source/revision mismatch' : '',
            ),
            'project' => ['root' => $project['root'], 'asset_profile' => $effectiveProfile],
            'kit' => [
                'repository' => $effectiveRepository,
                'ref' => $effectiveRef,
                'bundled_repository' => $bundledRepository,
                'bundled_ref' => $bundledRef,
                'configured_source' => $configuredSourceRaw,
                'configured_ref' => $explicitRef,
                'source_mismatch' => $sourceMismatch,
                'ref_mismatch' => $refMismatch,
            ],
            'kit_mismatch' => $kitMismatch,
            'warnings' => $warnings,
            'requested_recipes' => $requested,
            'transitive_dependencies' => $transitive,
            'all_recipes' => $allNames,
            'already_present_heuristic' => $alreadyPresent,
            'missing_recipes_heuristic' => $missingRecipes,
            'install_targets' => $installTargets,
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

    /** @return array{string, ?string} */
    private static function parseKitSource(string $source): array
    {
        if (1 === preg_match('~^(https?://[^/]+/.+?):([^:\s]+)$~', $source, $match) && Config::isValidKitRef($match[2])) {
            return [$match[1], $match[2]];
        }

        return [$source, null];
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

    /**
     * @return array{
     *     require: array<string, string>,
     *     require-dev: array<string, string>,
     *     installed: array<string, string>,
     *     locked: array<string, string>,
     * }
     */
    private function readProjectComposerMetadata(string $root, string $vendorDir): array
    {
        $composer = $this->readJsonSafe($root.'/composer.json');
        $installedJson = $this->readJsonSafe($root.'/'.$vendorDir.'/composer/installed.json');
        $lockJson = $this->readJsonSafe($root.'/composer.lock');

        $installed = [];
        $installedPackages = $installedJson['packages'] ?? $installedJson;
        if (is_array($installedPackages)) {
            foreach ($installedPackages as $pkg) {
                if (is_array($pkg) && is_string($pkg['name'] ?? null) && is_string($pkg['version'] ?? null)) {
                    $installed[$pkg['name']] = $pkg['version'];
                }
            }
        }

        $locked = [];
        foreach (['packages', 'packages-dev'] as $section) {
            if (!is_array($lockJson[$section] ?? null)) {
                continue;
            }
            foreach ($lockJson[$section] as $pkg) {
                if (is_array($pkg) && is_string($pkg['name'] ?? null) && is_string($pkg['version'] ?? null)) {
                    $locked[$pkg['name']] = $pkg['version'];
                }
            }
        }

        return [
            'require' => is_array($composer['require'] ?? null) ? $composer['require'] : [],
            'require-dev' => is_array($composer['require-dev'] ?? null) ? $composer['require-dev'] : [],
            'installed' => $installed,
            'locked' => $locked,
        ];
    }

    /** @return array<string, mixed> */
    private function readJsonSafe(string $path): array
    {
        if (!is_file($path) || !is_readable($path) || filesize($path) > 16 * 1024 * 1024) {
            return [];
        }
        try {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
