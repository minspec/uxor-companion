<?php

declare(strict_types=1);

namespace Xormania\UXor;

/** Static checks for the documented (or configured) installation layout, never a runtime health verdict. */
final class ComponentWiring
{
    /** Legacy pre-0.3.8 controller filenames retained solely to flag stale upgrades cleanly. */
    private const LEGACY_CONTROLLERS = [
        'modal' => 'flowbite_modal_controller.js',
        'data-table' => 'data_table_controller.js',
        'editor' => 'editor_controller.js',
        'dropzone' => 'dropzone_assist_controller.js',
    ];

    /**
     * @param array<string, array<string, mixed>> $allComponents
     */
    public function findings(array $project, array $component, string $profile, array $allComponents = []): array
    {
        if (!in_array($profile, ['auto', 'assetmapper', 'custom'], true)) {
            throw new \InvalidArgumentException('Asset profile must be auto, assetmapper, or custom.');
        }

        $paths = $project['config']['paths'] ?? [
            'importmap' => 'importmap.php',
            'controllers_dir' => 'assets/controllers',
            'controllers_json' => 'assets/controllers.json',
            'styles_dir' => 'assets/styles',
            'app_stylesheet' => 'assets/styles/app.css',
        ];
        $name = $component['name'];
        $reference = 'uxor://reference/'.$component['documentation'];
        $mapper = $project['packages']['symfony/asset-mapper'];
        $conventional = 'assetmapper' === $profile || ('auto' === $profile
            && (null !== $mapper['declared_in'] || null !== $mapper['installed_version'])
            && is_file($project['root'].'/'.$paths['importmap']));

        $result = [];
        $add = static function (string $check, string $subject, ?bool $passes, array $evidence, string $action) use (&$result, $reference): void {
            $result[] = [
                'check' => $check,
                'subject' => $subject,
                'status' => null === $passes ? 'unknown' : ($passes ? 'pass' : 'fail'),
                'evidence' => $evidence + ['reference' => $reference, 'scope' => 'static documented installation layout'],
                'suggested_action' => true === $passes ? null : $action,
            ];
        };

        $root = $project['root'];
        $importmap = $conventional ? $this->read($root, $paths['importmap']) : null;
        foreach ($component['manifest']['dependencies']['importmap'] ?? [] as $dependency) {
            $add(
                'component_importmap',
                $dependency,
                null === $importmap ? null : $this->hasLiteralKey($importmap, $dependency),
                ['file' => $paths['importmap'], 'profile' => $profile],
                'Complete the component manifest importmap requirements, or verify the equivalent custom asset pipeline.',
            );
        }

        // Data-driven controller checks from Schema v3 index (with legacy fallback for synthetic v2 fixtures).
        $controllerFiles = is_array($component['interaction']['controller_files'] ?? null)
            ? $component['interaction']['controller_files']
            : (isset(self::LEGACY_CONTROLLERS[$name]) ? ['assets/controllers/'.self::LEGACY_CONTROLLERS[$name]] : []);

        foreach ($controllerFiles as $controllerFile) {
            $basename = basename((string) $controllerFile);
            $path = rtrim($paths['controllers_dir'], '/').'/'.$basename;
            $add(
                'component_controller_file',
                $path,
                $conventional ? null !== $this->read($root, $path) : null,
                ['file' => $path, 'profile' => $profile],
                'Check the copied local Stimulus controller and its discovery path; configure extra.uxor.paths or use the custom profile for relocated behavior.',
            );
        }

        // Check Twig template files owned by the recipe so absent templates are caught when controllers survive them.
        $ownFiles = is_array($component['files'] ?? null) ? $component['files'] : [];
        $templateFiles = array_values(array_filter(
            array_map('strval', $ownFiles),
            static fn (string $file): bool => str_ends_with($file, '.twig'),
        ));
        if ([] === $templateFiles) {
            foreach ([...($component['twig_components'] ?? []), ...($component['app_templates'] ?? [])] as $tplEntry) {
                if (is_string($tplEntry['template'] ?? null) && '' !== $tplEntry['template']) {
                    $templateFiles[] = $tplEntry['template'];
                }
            }
            $templateFiles = array_values(array_unique($templateFiles));
            sort($templateFiles, SORT_STRING);
        }
        foreach ($templateFiles as $templatePath) {
            $add(
                'component_template_file',
                $templatePath,
                $conventional ? null !== $this->read($root, $templatePath) : null,
                ['file' => $templatePath, 'profile' => $profile],
                'Restore or reinstall the missing Twig template '.$templatePath.' for '.$name.', or verify its relocated application equivalent.',
            );
        }

        // Check shared JS modules owned directly by this recipe (e.g. assets/lib/uxor-dialog.js).
        $checkedSharedModules = [];
        foreach ($ownFiles as $ownFile) {
            $ownFile = (string) $ownFile;
            if (!str_starts_with($ownFile, 'assets/lib/')) {
                continue;
            }
            $checkedSharedModules[$ownFile] = true;
            $add(
                'component_shared_module',
                $ownFile,
                $conventional ? null !== $this->read($root, $ownFile) : null,
                ['file' => $ownFile, 'recipe' => $name, 'profile' => $profile],
                'Restore or reinstall the shared module '.$ownFile.' from the '.$name.' recipe.',
            );
        }

        // Only recommend removing a legacy pre-0.3.8 controller when file contents show UXor legacy markers.
        if (isset(self::LEGACY_CONTROLLERS[$name]) && is_array($component['interaction']['controller_files'] ?? null)) {
            $legacyName = self::LEGACY_CONTROLLERS[$name];
            $legacyPath = rtrim($paths['controllers_dir'], '/').'/'.$legacyName;
            $legacyContent = $conventional ? $this->read($root, $legacyPath) : null;
            if (null !== $legacyContent && !in_array('assets/controllers/'.$legacyName, $controllerFiles, true)) {
                if ($this->isLegacyUxorController($name, $legacyContent)) {
                    $add(
                        'legacy_controller_file',
                        $legacyPath,
                        false,
                        ['file' => $legacyPath, 'profile' => $profile, 'legacy_uxor_markers' => true],
                        'Remove leftover pre-0.3.8 UXor controller '.$legacyName.' after migrating to UXor 0.3.8+ uxor_* controllers.',
                    );
                } else {
                    $add(
                        'legacy_controller_file',
                        $legacyPath,
                        null,
                        ['file' => $legacyPath, 'profile' => $profile, 'legacy_uxor_markers' => false],
                        'Verify whether '.$legacyPath.' is an application-owned Stimulus controller (which can safely coexist with UXor 0.3.8+ uxor_* controllers) rather than a leftover pre-0.3.8 UXor file; do not delete application-owned code.',
                    );
                }
            }
        }

        // Data-driven stylesheet checks from Schema v3 index (with fallback for v2 fixtures).
        $stylesheets = is_array($component['interaction']['stylesheets'] ?? null)
            ? $component['interaction']['stylesheets']
            : (in_array($name, ['editor', 'dropzone'], true) ? ['assets/styles/uxor-'.$name.'.css'] : []);

        $stylesDir = $paths['styles_dir'] ?? 'assets/styles';
        foreach ($stylesheets as $stylesheet) {
            $filename = basename((string) $stylesheet);
            $path = rtrim($stylesDir, '/').'/'.$filename;
            $expectedRel = self::relativeStylesheetPath($paths['app_stylesheet'], $stylesDir, $filename);
            $add(
                'component_stylesheet_file',
                $path,
                $conventional ? null !== $this->read($root, $path) : null,
                ['file' => $path, 'profile' => $profile],
                'Check the stylesheet copied by Toolkit or its customized application equivalent.',
            );
            $imported = $conventional ? $this->hasStylesheetImport($root, $paths['app_stylesheet'], $filename, $stylesDir) : null;
            $add(
                'component_stylesheet_import',
                $filename,
                $imported,
                ['file' => $paths['app_stylesheet'], 'expected_import' => sprintf('@import "%s";', $expectedRel), 'profile' => $profile],
                sprintf('Import %s (`@import "%s";`) after the kit stylesheet as its README describes, or verify its custom build entry point.', $filename, $expectedRel),
            );
        }

        // Data-driven PHP class checks (e.g. src/UXor/Attributes/SafeAttributesExtension.php, src/UXor/DataTable/...).
        $checkedPhpClasses = [];
        foreach ($component['interaction']['php_classes'] ?? [] as $phpClass) {
            $phpPath = (string) $phpClass;
            $checkedPhpClasses[$phpPath] = true;
            $add(
                'component_php_class',
                $phpPath,
                $conventional ? null !== $this->read($root, $phpPath) : null,
                ['file' => $phpPath, 'profile' => $profile],
                'Reinstall the recipe or verify the application-owned PHP class under src/UXor/ and its Symfony service registration.',
            );
        }

        // Check required shared-recipe dependencies (e.g. dialog -> assets/lib/uxor-dialog.js, attributes -> SafeAttributesExtension.php)
        // so wholly missing shared modules are diagnosed whenever a dependent recipe is installed.
        if ([] !== $allComponents) {
            $depNames = is_array($component['resolved_dependencies']['recipes'] ?? null)
                ? $component['resolved_dependencies']['recipes']
                : (is_array($component['manifest']['dependencies']['recipe'] ?? null) ? $component['manifest']['dependencies']['recipe'] : []);
            foreach ($depNames as $depName) {
                $depName = (string) $depName;
                $dep = $allComponents[$depName] ?? null;
                if (!is_array($dep)) {
                    continue;
                }
                $depFiles = is_array($dep['files'] ?? null) ? $dep['files'] : [];
                $isSharedRecipe = 'Shared code' === ($dep['category'] ?? null)
                    || array_any($depFiles, static fn (mixed $f): bool => is_string($f) && str_starts_with($f, 'assets/lib/'));
                if (!$isSharedRecipe) {
                    continue;
                }
                foreach ($depFiles as $depFile) {
                    $depFile = (string) $depFile;
                    if (str_starts_with($depFile, 'assets/lib/') && !isset($checkedSharedModules[$depFile])) {
                        $checkedSharedModules[$depFile] = true;
                        $add(
                            'component_shared_module',
                            $depFile,
                            $conventional ? null !== $this->read($root, $depFile) : null,
                            ['file' => $depFile, 'recipe' => $depName, 'required_by' => $name, 'profile' => $profile],
                            sprintf('Install or restore the shared "%s" recipe (%s) required by %s.', $depName, $depFile, $name),
                        );
                    } elseif (str_starts_with($depFile, 'src/') && str_ends_with($depFile, '.php') && !isset($checkedPhpClasses[$depFile])) {
                        $checkedPhpClasses[$depFile] = true;
                        $add(
                            'component_php_class',
                            $depFile,
                            $conventional ? null !== $this->read($root, $depFile) : null,
                            ['file' => $depFile, 'recipe' => $depName, 'required_by' => $name, 'profile' => $profile],
                            sprintf('Install or restore the shared "%s" recipe (%s) required by %s.', $depName, $depFile, $name),
                        );
                    }
                }
            }
        }

        if ('dropzone' === $name) {
            $controllers = $conventional ? $this->read($root, $paths['controllers_json']) : null;
            $config = null;
            if (null !== $controllers) {
                try {
                    $decoded = json_decode($controllers, true, 512, JSON_THROW_ON_ERROR);
                    $candidate = is_array($decoded) ? ($decoded['controllers']['@symfony/ux-dropzone']['dropzone'] ?? []) : [];
                    $config = is_array($candidate) ? $candidate : [];
                } catch (\JsonException) {
                    $config = [];
                }
            }
            $add(
                'component_controller_enabled',
                '@symfony/ux-dropzone/dropzone',
                null === $config ? null : true === ($config['enabled'] ?? null),
                ['file' => $paths['controllers_json'], 'profile' => $profile],
                'Enable the native UX Dropzone controller in controllers.json as the README describes.',
            );
            $autoimport = is_array($config['autoimport'] ?? null) ? $config['autoimport'] : [];
            $add(
                'component_default_stylesheet_disabled',
                '@symfony/ux-dropzone/dist/style.min.css',
                null === $config ? null : array_key_exists('@symfony/ux-dropzone/dist/style.min.css', $autoimport)
                    && false === $autoimport['@symfony/ux-dropzone/dist/style.min.css'],
                ['file' => $paths['controllers_json'], 'profile' => $profile],
                'Disable the upstream Dropzone stylesheet autoimport so the UXor replacement is used.',
            );
            $add(
                'component_importmap',
                '@symfony/ux-dropzone',
                null === $importmap ? null : $this->hasLiteralKey($importmap, '@symfony/ux-dropzone'),
                ['file' => $paths['importmap'], 'profile' => $profile],
                'Complete native UX Dropzone package/Flex setup and its importmap entry, or verify the custom pipeline.',
            );
        }

        $add(
            'component_runtime_verification',
            $name,
            null,
            ['application_executed' => false, 'profile' => $profile],
            'Verify actual controller connection, computed CSS and the requested Turbo/Live/browser journey. Static checks do not prove source provenance or runtime behavior.',
        );

        return $result;
    }

    /**
     * Heuristically detects recipes whose copied files appear present in the project root.
     * When $includePartial is true (used by batch `doctor --all-installed`), any recipe with at least one
     * copied file or verified leftover pre-0.3.8 UXor controller present is returned so missing wiring is diagnosed;
     * when false (used by `plan`), all copied files must be present before treating a recipe as installed.
     * File presence never proves UXor source provenance or version.
     *
     * @param array<string, array<string, mixed>> $components
     *
     * @return list<string>
     */
    public function detectInstalledRecipes(array $project, array $components, bool $includePartial = false): array
    {
        $root = $project['root'];
        $paths = $project['config']['paths'] ?? [
            'controllers_dir' => 'assets/controllers',
            'styles_dir' => 'assets/styles',
        ];
        $detected = [];
        foreach ($components as $name => $component) {
            $files = is_array($component['files'] ?? null) ? $component['files'] : [];
            if ([] === $files) {
                continue;
            }
            if ($includePartial) {
                $anyPresent = false;
                foreach ($files as $relative) {
                    $mapped = $this->mapProjectPath((string) $relative, $paths);
                    if (null !== $this->read($root, $mapped)) {
                        $anyPresent = true;
                        break;
                    }
                }
                if (!$anyPresent && isset(self::LEGACY_CONTROLLERS[$name])) {
                    $legacyPath = rtrim($paths['controllers_dir'] ?? 'assets/controllers', '/').'/'.self::LEGACY_CONTROLLERS[$name];
                    $legacyContent = $this->read($root, $legacyPath);
                    $anyPresent = null !== $legacyContent && $this->isLegacyUxorController($name, $legacyContent);
                }
                if ($anyPresent) {
                    $detected[] = $name;
                }
                continue;
            }
            $allPresent = true;
            foreach ($files as $relative) {
                $mapped = $this->mapProjectPath((string) $relative, $paths);
                if (null === $this->read($root, $mapped)) {
                    $allPresent = false;
                    break;
                }
            }
            if ($allPresent) {
                $detected[] = $name;
            }
        }
        sort($detected, SORT_STRING);

        return $detected;
    }

    public function hasImportmapKey(string $root, string $importmapPath, string $key): ?bool
    {
        $content = $this->read($root, $importmapPath);

        return null === $content ? null : $this->hasLiteralKey($content, $key);
    }

    public static function relativeStylesheetPath(string $appStylesheet, string $stylesDir, string $filename): string
    {
        $fromDir = dirname(ProjectPath::relative($appStylesheet));
        $fromParts = ('.' === $fromDir || '' === $fromDir) ? [] : explode('/', trim($fromDir, '/'));
        $toDir = trim(ProjectPath::relative($stylesDir), '/');
        $toParts = '' === $toDir ? [] : explode('/', $toDir);
        $toParts[] = ltrim($filename, '/');

        $common = 0;
        $max = min(count($fromParts), count($toParts) - 1);
        while ($common < $max && $fromParts[$common] === $toParts[$common]) {
            ++$common;
        }

        $up = count($fromParts) - $common;
        $remainder = array_slice($toParts, $common);
        if (0 === $up) {
            return './'.implode('/', $remainder);
        }

        return str_repeat('../', $up).implode('/', $remainder);
    }

    public function hasStylesheetImport(string $root, string $appStylesheetPath, string $filename, ?string $stylesDir = null): ?bool
    {
        $css = $this->read($root, $appStylesheetPath);
        if (null === $css) {
            return null;
        }
        $css = preg_replace('~/\*.*?\*/~s', '', $css) ?? $css;
        $expectedRel = self::relativeStylesheetPath($appStylesheetPath, $stylesDir ?? dirname($appStylesheetPath), $filename);
        $pattern = str_starts_with($expectedRel, './')
            ? '(?:\./)?'.preg_quote(substr($expectedRel, 2), '~')
            : preg_quote($expectedRel, '~');

        return 1 === preg_match('~@import\s+(?:url\(\s*)?[\'"]'.$pattern.'[\'"]~', $css);
    }

    private function isLegacyUxorController(string $recipe, string $content): bool
    {
        if (str_contains($content, 'uxor-turbo.js')
            || str_contains($content, 'uxor-dialog.js')
            || str_contains($content, 'uxor-floating.js')
            || str_contains($content, 'uxor-pending.js')) {
            return true;
        }

        return match ($recipe) {
            'modal' => str_contains($content, 'uxor.modal.') || (str_contains($content, 'SHOWN_AS_MODAL') && str_contains($content, 'data-closing')),
            'data-table' => str_contains($content, 'isPromotedFrameCache') && str_contains($content, 'turbo:submit-start'),
            'editor' => str_contains($content, '@tiptap/core') || str_contains($content, 'uxor-editor'),
            'dropzone' => str_contains($content, 'symfony--ux-dropzone--dropzone') || str_contains($content, 'data-dropzone-slot'),
            default => false,
        };
    }

    /** @param array<string, string> $paths */
    private function mapProjectPath(string $relative, array $paths): string
    {
        if (str_starts_with($relative, 'assets/controllers/')) {
            return rtrim($paths['controllers_dir'] ?? 'assets/controllers', '/').'/'.substr($relative, strlen('assets/controllers/'));
        }
        if (str_starts_with($relative, 'assets/styles/')) {
            return rtrim($paths['styles_dir'] ?? 'assets/styles', '/').'/'.substr($relative, strlen('assets/styles/'));
        }

        return $relative;
    }

    private function read(string $root, string $path): ?string
    {
        $file = realpath($root.'/'.$path);
        if (false === $file || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)
            || !is_readable($file) || filesize($file) > 256 * 1024) {
            return null;
        }
        $value = file_get_contents($file);

        return false === $value ? null : $value;
    }

    private function hasLiteralKey(string $php, string $key): bool
    {
        $tokens = array_values(array_filter(token_get_all($php), static fn ($token): bool => !is_array($token)
            || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        foreach ($tokens as $position => $token) {
            if (is_array($token) && T_CONSTANT_ENCAPSED_STRING === $token[0]
                && trim($token[1], "\"'") === $key && is_array($tokens[$position + 1] ?? null)
                && T_DOUBLE_ARROW === $tokens[$position + 1][0]) {
                return true;
            }
        }

        return false;
    }
}
