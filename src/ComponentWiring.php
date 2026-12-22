<?php

declare(strict_types=1);

namespace Minspec\UXor;

/** Static checks for the documented (or configured) installation layout, never a runtime health verdict. */
final class ComponentWiring
{
    public function findings(array $project, array $component, string $profile): array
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
        $conventional = $this->usesAssetMapper($project, $profile);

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

        $interaction = $component['interaction'] ?? [];
        $files = $component['files'] ?? array_unique([
            ...($interaction['controller_files'] ?? []),
            ...($interaction['stylesheets'] ?? []),
            ...($interaction['php_classes'] ?? []),
            ...array_column($component['twig_components'] ?? [], 'template'),
            ...array_column($component['app_templates'] ?? [], 'template'),
        ]);
        foreach ($files as $source) {
            $path = $this->mapProjectPath($source, $paths);
            [$check, $action] = match (true) {
                str_starts_with($source, 'assets/controllers/') => ['component_controller_file', 'Check the local Stimulus controller and discovery path in extra.uxor.paths.'],
                str_starts_with($source, 'assets/styles/') => ['component_stylesheet_file', 'Check the copied stylesheet or its customized application equivalent.'],
                str_starts_with($source, 'assets/lib/') => ['component_shared_module', 'Check the shared JavaScript module and its imports.'],
                str_ends_with($source, '.twig') => ['component_template_file', 'Check the copied Twig template or its relocated application equivalent.'],
                str_starts_with($source, 'src/') && str_ends_with($source, '.php') => ['component_php_class', 'Check the application-owned PHP class and its Symfony service registration.'],
                default => ['component_file', 'Check the copied recipe file or its customized application equivalent.'],
            };
            $digest = ($project['compare_recipe_files'] ?? true) ? ($component['source_files_sha256'][$name.'/'.$source] ?? null) : null;
            $state = $conventional ? $this->fileState($root, $path, $digest) : 'unknown';
            $passes = match ($state) {
                'unknown' => null,
                'missing' => false,
                default => true,
            };
            $add(
                $check,
                $path,
                $passes,
                ['file' => $path, 'recipe' => $name, 'profile' => $profile, 'file_state' => $state],
                $conventional && null === $passes
                    ? 'Review this path manually. The file is linked, unreadable, or larger than 256 KiB.'
                    : $action,
            );
        }

        $stylesDir = $paths['styles_dir'] ?? 'assets/styles';
        foreach ($interaction['stylesheets'] ?? [] as $stylesheet) {
            $filename = basename((string) $stylesheet);
            $expectedRel = self::relativeStylesheetPath($paths['app_stylesheet'], $stylesDir, $filename);
            $imported = $conventional ? $this->hasStylesheetImport($root, $paths['app_stylesheet'], $filename, $stylesDir) : null;
            $add(
                'component_stylesheet_import',
                $filename,
                $imported,
                ['file' => $paths['app_stylesheet'], 'expected_import' => sprintf('@import "%s";', $expectedRel), 'profile' => $profile],
                sprintf('Import %s (`@import "%s";`) as its README describes, or verify its custom build entry point.', $filename, $expectedRel),
            );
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

    public function usesAssetMapper(array $project, string $profile): bool
    {
        $mapper = $project['packages']['symfony/asset-mapper'];
        $importmap = $project['config']['paths']['importmap'] ?? 'importmap.php';

        return 'assetmapper' === $profile || ('auto' === $profile
            && (null !== $mapper['declared_in'] || null !== $mapper['installed_version'])
            && is_file($project['root'].'/'.$importmap));
    }

    /**
     * Heuristically detects recipes whose copied files appear present in the project root.
     * Batch doctor includes partial and unverified copies so missing wiring is diagnosed.
     * Strict detection requires every copied file to be present and readable.
     * File presence never proves UXor source provenance or version.
     *
     * @param array<string, array<string, mixed>> $components
     *
     * @return list<string>
     */
    public function detectInstalledRecipes(array $project, array $components, bool $includePartial = false): array
    {
        $detected = [];
        foreach ($components as $name => $component) {
            $files = $this->recipePresence($project, $component);
            if ($includePartial ? [] !== $files['present'] || [] !== $files['unknown']
                : [] !== $files['present'] && [] === $files['missing'] && [] === $files['unknown']) {
                $detected[] = $name;
            }
        }
        sort($detected, SORT_STRING);

        return $detected;
    }

    /** @return array{present: list<string>, missing: list<string>, unknown: list<string>, different: list<string>} */
    public function recipePresence(array $project, array $component, ?string $compareRecipe = null): array
    {
        $files = ['present' => [], 'missing' => [], 'unknown' => [], 'different' => []];
        foreach ($component['files'] ?? [] as $source) {
            $path = $this->mapProjectPath($source, $project['config']['paths'] ?? []);
            $digest = null === $compareRecipe ? null : ($component['source_files_sha256'][$compareRecipe.'/'.$source] ?? null);
            $state = $this->fileState($project['root'], $path, $digest);
            if ('different' === $state) {
                $files['different'][] = $path;
            }
            $files[in_array($state, ['matching', 'different'], true) ? 'present' : $state][] = $path;
        }

        return $files;
    }

    private function fileState(string $root, string $path, ?string $digest = null): string
    {
        try {
            $file = ProjectPath::writablePath($root, $path);
        } catch (\InvalidArgumentException) {
            return 'unknown';
        }
        if (!file_exists($file)) {
            return 'missing';
        }
        if (!is_file($file) || !is_readable($file) || filesize($file) > 256 * 1024) {
            return 'unknown';
        }
        if (null === $digest) {
            return 'present';
        }
        $content = $this->read($root, $path);

        return null === $content ? 'unknown' : (hash('sha256', $content) === $digest ? 'matching' : 'different');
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
