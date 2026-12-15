<?php

declare(strict_types=1);

namespace Minspec\UXor;

/**
 * Per-application UXor companion configuration loaded from composer.json extra.uxor.
 * All paths are project-relative so custom Symfony layouts never collide with defaults.
 */
final readonly class Config
{
    public const DEFAULT_KIT_SOURCE = 'https://github.com/minspec/uxor';
    public const DEFAULT_BOOTSTRAP_JS = 'assets/bootstrap.js';
    public const STIMULUS_BOOTSTRAPS = [self::DEFAULT_BOOTSTRAP_JS, 'assets/stimulus_bootstrap.js'];
    public const DEFAULT_COMPONENT_PATHS = [
        'templates/components',
        'templates/uxor',
        'src/UXor',
        'assets/controllers',
        'assets/lib',
    ];

    /**
     * @param list<string> $componentPaths
     */
    public function __construct(
        public string $assetProfile = 'auto',
        public string $kitSource = self::DEFAULT_KIT_SOURCE,
        public array $componentPaths = self::DEFAULT_COMPONENT_PATHS,
        public string $importmap = 'importmap.php',
        public string $controllersDir = 'assets/controllers',
        public string $controllersJson = 'assets/controllers.json',
        public string $stylesDir = 'assets/styles',
        public string $appStylesheet = 'assets/styles/app.css',
        public string $bootstrapJs = self::DEFAULT_BOOTSTRAP_JS,
        public string $console = 'bin/console',
        public ?string $kitRef = null,
        public ?string $snapshotSha256 = null,
    ) {
        if (!in_array($this->assetProfile, ['auto', 'assetmapper', 'custom'], true)) {
            throw new \InvalidArgumentException('extra.uxor.asset-profile must be auto, assetmapper, or custom.');
        }
        if (null !== $this->kitRef && !self::isValidKitRef($this->kitRef)) {
            throw new \InvalidArgumentException('extra.uxor.kit-ref must be a valid Git tag, branch, or commit SHA.');
        }
        if (null !== $this->snapshotSha256 && (
            1 !== preg_match('/^[a-f0-9]{64}$/D', $this->snapshotSha256)
            || self::DEFAULT_KIT_SOURCE !== rtrim($this->kitSource, '/')
            || 1 !== preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D', $this->kitRef ?? '')
        )) {
            throw new \InvalidArgumentException('Snapshots require the official UXor kit, an explicit X.Y.Z kit-ref and a lowercase snapshot-sha256 digest.');
        }
    }

    public static function isValidKitRef(string $ref): bool
    {
        return '' !== $ref
            && !str_contains($ref, '..')
            && !str_contains($ref, '//')
            && !str_ends_with($ref, '/')
            && 1 === preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]{0,127}$/D', $ref);
    }

    public static function fromComposer(array $composer): self
    {
        $raw = $composer['extra']['uxor'] ?? [];
        if (!is_array($raw)) {
            throw new \InvalidArgumentException('composer.json extra.uxor must be an object.');
        }

        $assetProfile = self::stringOption($raw, 'asset-profile', 'auto');
        $kitSource = self::stringOption($raw, 'kit-source', self::DEFAULT_KIT_SOURCE);
        $kitRef = null;
        if (array_key_exists('kit-ref', $raw) && null !== $raw['kit-ref']) {
            if (!is_string($raw['kit-ref']) || '' === trim($raw['kit-ref'])) {
                throw new \InvalidArgumentException('extra.uxor.kit-ref must be a non-empty string.');
            }
            $kitRef = trim($raw['kit-ref']);
        }

        $componentPaths = self::DEFAULT_COMPONENT_PATHS;
        if (array_key_exists('component-paths', $raw)) {
            if (!is_array($raw['component-paths']) || !array_is_list($raw['component-paths'])) {
                throw new \InvalidArgumentException('extra.uxor.component-paths must be a list of project-relative paths.');
            }
            $componentPaths = array_map(
                static function (mixed $path): string {
                    if (!is_string($path)) {
                        throw new \InvalidArgumentException('extra.uxor.component-paths entries must be strings.');
                    }

                    return ProjectPath::relative($path);
                },
                $raw['component-paths'],
            );
        }

        $paths = $raw['paths'] ?? [];
        if (!is_array($paths)) {
            throw new \InvalidArgumentException('extra.uxor.paths must be an object.');
        }

        return new self(
            assetProfile: $assetProfile,
            kitSource: $kitSource,
            componentPaths: $componentPaths,
            importmap: self::pathOption($paths, 'importmap', 'importmap.php'),
            controllersDir: self::pathOption($paths, 'controllers-dir', 'assets/controllers'),
            controllersJson: self::pathOption($paths, 'controllers-json', 'assets/controllers.json'),
            stylesDir: self::pathOption($paths, 'styles-dir', 'assets/styles'),
            appStylesheet: self::pathOption($paths, 'app-stylesheet', 'assets/styles/app.css'),
            bootstrapJs: self::pathOption($paths, 'bootstrap-js', self::DEFAULT_BOOTSTRAP_JS),
            console: self::pathOption($paths, 'console', 'bin/console'),
            kitRef: $kitRef,
            snapshotSha256: array_key_exists('snapshot-sha256', $raw) ? self::stringOption($raw, 'snapshot-sha256', '') : null,
        );
    }

    public function toArray(): array
    {
        return [
            'asset_profile' => $this->assetProfile,
            'kit_source' => $this->kitSource,
            'kit_ref' => $this->kitRef,
            'snapshot_sha256' => $this->snapshotSha256,
            'component_paths' => $this->componentPaths,
            'paths' => [
                'importmap' => $this->importmap,
                'controllers_dir' => $this->controllersDir,
                'controllers_json' => $this->controllersJson,
                'styles_dir' => $this->stylesDir,
                'app_stylesheet' => $this->appStylesheet,
                'bootstrap_js' => $this->bootstrapJs,
                'console' => $this->console,
            ],
        ];
    }

    private static function stringOption(array $raw, string $key, string $default): string
    {
        if (!array_key_exists($key, $raw)) {
            return $default;
        }
        if (!is_string($raw[$key]) || '' === trim($raw[$key])) {
            throw new \InvalidArgumentException(sprintf('extra.uxor.%s must be a non-empty string.', $key));
        }

        return $raw[$key];
    }

    private static function pathOption(array $paths, string $key, string $default): string
    {
        if (!array_key_exists($key, $paths)) {
            return $default;
        }
        if (!is_string($paths[$key])) {
            throw new \InvalidArgumentException(sprintf('extra.uxor.paths.%s must be a project-relative path string.', $key));
        }

        return ProjectPath::relative($paths[$key]);
    }
}
