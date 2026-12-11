<?php

declare(strict_types=1);

namespace Xormania\UXor\Tools;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\UX\Toolkit\Component\ComponentDocParser;
use Symfony\UX\Toolkit\Component\PropsDeclarationParser;

/**
 * Maintainer-only export of UXor kit catalog, manifests and documentation into resources/uxor/.
 *
 * Reads the canonical kit inputs from any local checkout of xormania/uxor (passed via --source),
 * never relying on Git or checkout state: the output depends on the input bytes only, so the
 * index records their digest (`source.inputs_sha256`) and the release ref its repository links
 * use (`source.ref`), never a commit SHA.
 */
final class ReferenceGenerator
{
    public const REPOSITORY = 'https://github.com/xormania/uxor';
    public const SCHEMA_VERSION = 3;

    /** Kit documents bundled alongside every recipe README. */
    public const GUIDES = [
        'README.md',
        'INSTALL.md',
        'FOR-AGENTS.md',
        'docs/GUIDE.md',
        'docs/APPLICATION-TESTING.md',
        'docs/RECIPES.md',
        'docs/PROJECT-AGENTS-SNIPPET.md',
        'LICENSE',
        'NOTICE',
    ];

    /** The digest of the inputs: SHA-256 of `sha256sum`'s lines (`<sha256>  <path>\n`) for the sorted input paths. */
    public static function inputsDigest(array $inputs): string
    {
        ksort($inputs, SORT_STRING);
        $lines = '';
        foreach ($inputs as $path => $sha256) {
            $lines .= $sha256.'  '.$path."\n";
        }

        return hash('sha256', $lines);
    }

    /**
     * The release the references link by default: the version of the source's CHANGELOG.md latest `## [X.Y.Z]`
     * heading. No heading is an error, never a branch.
     */
    public static function releaseRef(string $source): string
    {
        $changelog = @file_get_contents($source.'/CHANGELOG.md');
        if (false === $changelog || !preg_match('~^## \[(\d+\.\d+\.\d+)\]~m', $changelog, $match)) {
            throw new RuntimeException('CHANGELOG.md has no `## [X.Y.Z]` heading: no release for the links (give one with --ref).');
        }

        return $match[1];
    }

    /** @return array<string, string> Paths relative to the generated bundle directory, sorted, with their bytes. */
    public function build(string $source, ?string $ref = null): array
    {
        if (!class_exists(ComponentDocParser::class) || !class_exists(PropsDeclarationParser::class)) {
            throw new RuntimeException(
                'Missing required Symfony UX Toolkit parser classes (ComponentDocParser / PropsDeclarationParser). Run `composer install` before generating schema v3 references.',
            );
        }

        $ref ??= self::releaseRef($source);
        if (!preg_match('~^[A-Za-z0-9][A-Za-z0-9._-]*(?:/[A-Za-z0-9._-]+)*$~D', $ref) || str_contains($ref, '..') || strlen($ref) > 100) {
            throw new RuntimeException('Use a tag or branch name of the kit repository as --ref (default: the latest version in CHANGELOG.md).');
        }
        $root = realpath($source);
        if (false === $root || !is_dir($root)) {
            throw new RuntimeException('The kit source directory does not exist: '.$source);
        }

        /** @var array<string, string> $inputs path => SHA-256 of the bytes read */
        $inputs = [];
        $read = static function (string $path) use ($root, &$inputs): string {
            $absolute = realpath($root.'/'.$path);
            if (false === $absolute || !is_file($absolute) || is_link($root.'/'.$path) || $absolute !== $root.'/'.$path) {
                throw new RuntimeException('Reference input is not a regular file of the kit source: '.$path);
            }
            $content = file_get_contents($absolute);
            if (false === $content) {
                throw new RuntimeException('Cannot read kit source file: '.$path);
            }
            $inputs[$path] = hash('sha256', $content);

            return $content;
        };

        $kitSource = $read('manifest.json');
        $kit = json_decode($kitSource, true, 512, JSON_THROW_ON_ERROR);
        if (self::REPOSITORY !== ($kit['homepage'] ?? null)) {
            throw new RuntimeException('The kit source manifest must identify '.self::REPOSITORY.'.');
        }

        $catalog = [];
        $category = null;
        foreach (explode("\n", $read('docs/RECIPES.md')) as $line) {
            if (preg_match('/^## (.+)$/', $line, $match)) {
                $category = self::plain($match[1]);
            } elseif (preg_match('/^\| \[`([a-z0-9-]+)`\]\((?:\.\.\/)?\1\/README\.md\)([^|]*)\| (.+) \|$/', $line, $match)) {
                if (null === $category || isset($catalog[$match[1]])) {
                    throw new RuntimeException('Missing category or duplicate catalog recipe: '.$match[1]);
                }
                $catalog[$match[1]] = [
                    'summary' => self::plain($match[3]),
                    'category' => $category,
                    'interactive' => str_contains($match[2], '✦'),
                ];
            }
        }

        $names = [];
        foreach (glob($root.'/*/manifest.json') ?: [] as $path) {
            $name = basename(dirname($path));
            if (!preg_match('/^[a-z0-9][a-z0-9-]*$/D', $name)) {
                throw new RuntimeException('Unsupported recipe directory: '.$name);
            }
            $names[] = $name;
        }
        sort($names, SORT_STRING);
        $listed = array_keys($catalog);
        sort($listed, SORT_STRING);
        if ([] === $names || $names !== $listed) {
            throw new RuntimeException('UXor catalog and recipe manifest directories do not match.');
        }

        $docParser = new ComponentDocParser();
        $propsParser = new PropsDeclarationParser();

        /** @var array<string, array<string, mixed>> $manifests */
        $manifests = [];
        /** @var array<string, string> $manifestHashes */
        $manifestHashes = [];
        foreach ($names as $name) {
            $manifestSource = $read($name.'/manifest.json');
            $manifest = json_decode($manifestSource, true, 512, JSON_THROW_ON_ERROR);
            foreach ($manifest['dependencies']['recipe'] ?? [] as $dependency) {
                if (!isset($catalog[$dependency])) {
                    throw new RuntimeException($name.' depends on missing recipe '.$dependency.'.');
                }
            }
            $manifests[$name] = $manifest;
            $manifestHashes[$name] = hash('sha256', $manifestSource);
        }

        // Compute transitive dependency graph and reverse block usage.
        $resolvedDeps = [];
        foreach ($names as $name) {
            $visited = [];
            $queue = array_values($manifests[$name]['dependencies']['recipe'] ?? []);
            while ([] !== $queue) {
                $dep = array_shift($queue);
                if ($dep === $name || isset($visited[$dep])) {
                    continue;
                }
                $visited[$dep] = true;
                foreach ($manifests[$dep]['dependencies']['recipe'] ?? [] as $next) {
                    if (!isset($visited[$next])) {
                        $queue[] = $next;
                    }
                }
            }
            $recipes = array_keys($visited);
            sort($recipes, SORT_STRING);

            $composer = [];
            $importmap = [];
            foreach ([$name, ...$recipes] as $depName) {
                foreach ($manifests[$depName]['dependencies']['composer'] ?? [] as $pkg) {
                    $composer[$pkg] = true;
                }
                foreach ($manifests[$depName]['dependencies']['importmap'] ?? [] as $pkg) {
                    $importmap[$pkg] = true;
                }
            }
            $composerList = array_keys($composer);
            sort($composerList, SORT_STRING);
            $importmapList = array_keys($importmap);
            sort($importmapList, SORT_STRING);

            $resolvedDeps[$name] = [
                'recipes' => $recipes,
                'composer' => $composerList,
                'importmap' => $importmapList,
            ];
        }

        $usedInBlocks = [];
        foreach ($names as $name) {
            if ('block' !== ($manifests[$name]['type'] ?? 'component')) {
                continue;
            }
            foreach ($resolvedDeps[$name]['recipes'] as $dep) {
                $usedInBlocks[$dep][$name] = true;
            }
        }

        $scannedByRecipe = [];
        $ownInteractive = [];
        foreach ($names as $name) {
            $scanned = $this->scanRecipeFiles($root, $name, $manifests[$name], $resolvedDeps[$name], $read, $docParser, $propsParser);
            $scannedByRecipe[$name] = $scanned;
            $ownInteractive[$name] = $catalog[$name]['interactive'] || [] !== $scanned['controllers'];
        }

        $components = [];
        foreach ($names as $name) {
            $manifest = $manifests[$name];
            $scanned = $scannedByRecipe[$name];
            $blocksUsing = array_keys($usedInBlocks[$name] ?? []);
            sort($blocksUsing, SORT_STRING);
            $shipsController = $ownInteractive[$name];
            $delegatedInteractive = array_values(array_filter(
                $resolvedDeps[$name]['recipes'],
                static fn (string $dep): bool => $ownInteractive[$dep] ?? false,
            ));
            sort($delegatedInteractive, SORT_STRING);
            $interactive = $shipsController || [] !== $delegatedInteractive;
            if ($interactive) {
                $scanned['capabilities']['interactive'] = true;
            }
            $capabilities = array_keys($scanned['capabilities']);
            sort($capabilities, SORT_STRING);

            $entry = [
                'summary' => $catalog[$name]['summary'],
                'category' => $catalog[$name]['category'],
                'type' => (string) ($manifest['type'] ?? 'component'),
                'interactive' => $interactive,
                'install_command' => sprintf('php bin/console ux:install %s --kit=%s:%s', $name, self::REPOSITORY, $ref),
                'twig_components' => $scanned['twig_components'],
                'files' => $scanned['files'],
                'source_files_sha256' => $scanned['source_files_sha256'],
                'interaction' => [
                    'ships_controller' => $shipsController,
                    'delegated_interactive_recipes' => $delegatedInteractive,
                    'controllers' => $scanned['controllers'],
                    'controller_files' => $scanned['controller_files'],
                    'stylesheets' => $scanned['stylesheets'],
                    'php_classes' => $scanned['php_classes'],
                    'capabilities' => $capabilities,
                ],
                'resolved_dependencies' => $resolvedDeps[$name],
                'used_in_blocks' => $blocksUsing,
                'manifest' => $manifest,
                'manifest_sha256' => $manifestHashes[$name],
                'documentation' => $name.'/README.md',
                'source_url' => self::REPOSITORY.'/tree/'.$ref.'/'.$name,
            ];
            if ([] !== $scanned['app_templates']) {
                $entry['app_templates'] = $scanned['app_templates'];
            }
            $components[$name] = $entry;
        }

        $paths = self::GUIDES;
        foreach ($names as $name) {
            $paths[] = $name.'/README.md';
        }
        sort($paths, SORT_STRING);
        $selected = array_fill_keys($paths, true);

        $files = [];
        $documents = [];
        foreach ($paths as $path) {
            $original = $read($path);
            if (str_ends_with($path, '.md')) {
                $content = $this->stripBundleOmitted($original);
                if (preg_match('/^([a-z0-9-]+)\/README\.md$/', $path, $readmeMatch) && isset($components[$readmeMatch[1]])) {
                    $content = $this->expandDirectives($content, $readmeMatch[1], $components[$readmeMatch[1]]);
                }
                $content = $this->rewriteLinks($content, $path, $root, $ref, $selected);
                $this->assertNoUnversionedAgentLinks($content, $path);
            } else {
                $content = $original;
            }
            $files['docs/'.$path] = $content;
            $documents[$path] = [
                'path' => 'docs/'.$path,
                'sha256' => hash('sha256', $content),
                'source_sha256' => hash('sha256', $original),
                'source_url' => self::REPOSITORY.'/blob/'.$ref.'/'.$path,
            ];
        }

        $index = [
            'schema_version' => self::SCHEMA_VERSION,
            'source' => [
                'repository' => self::REPOSITORY,
                'ref' => $ref,
                'inputs_sha256' => self::inputsDigest($inputs),
                'manifest_sha256' => $inputs['manifest.json'],
                'license' => $kit['license'],
            ],
            'kit' => $kit,
            'components' => $components,
            'documents' => $documents,
        ];
        $files['index.json'] = json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
        ksort($files, SORT_STRING);

        return $files;
    }

    /**
     * Writes the files into a directory, then removes the files the build no longer makes and any directory left empty.
     *
     * @param array<string, string> $files
     */
    public function write(array $files, string $directory): void
    {
        if (is_link($directory)) {
            throw new RuntimeException('The generated bundle directory must not be a symbolic link.');
        }
        $existing = self::listFiles($directory);
        foreach ($files as $path => $content) {
            $parent = dirname($directory.'/'.$path);
            if (!is_dir($parent) && !mkdir($parent, 0777, true) && !is_dir($parent)) {
                throw new RuntimeException('Cannot create '.$parent);
            }
            if (false === file_put_contents($directory.'/'.$path, $content)) {
                throw new RuntimeException('Cannot write generated reference: '.$path);
            }
        }
        foreach (array_diff(array_keys($existing), array_keys($files)) as $path) {
            if (!unlink($directory.'/'.$path)) {
                throw new RuntimeException('Cannot remove obsolete generated reference: '.$path);
            }
        }
        if (is_dir($directory)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($iterator as $entry) {
                if ($entry->isDir() && !$entry->isLink() && [] === array_diff(scandir($entry->getPathname()) ?: ['?'], ['.', '..'])) {
                    rmdir($entry->getPathname());
                }
            }
        }
    }

    /**
     * The files that differ between two bundle directories, byte for byte, sorted: each with `changed`, `missing`
     * (in $actual) or `unexpected` (only in $actual).
     *
     * @return array<string, string>
     */
    public static function compare(string $expected, string $actual): array
    {
        $want = self::listFiles($expected);
        $have = self::listFiles($actual);
        $stale = [];
        foreach ($want as $path => $file) {
            if (!isset($have[$path])) {
                $stale[$path] = 'missing';
            } elseif (file_get_contents($file) !== file_get_contents($have[$path])) {
                $stale[$path] = 'changed';
            }
        }
        foreach (array_diff_key($have, $want) as $path => $file) {
            $stale[$path] = 'unexpected';
        }
        ksort($stale, SORT_STRING);

        return $stale;
    }

    /**
     * @param array<string, mixed>                                                $manifest
     * @param array{recipes: list<string>, composer: list<string>, importmap: list<string>} $resolved
     * @param callable(string): string                                            $read
     *
     * @return array{
     *     twig_components: list<array<string, mixed>>,
     *     app_templates: list<array<string, mixed>>,
     *     files: list<string>,
     *     source_files_sha256: array<string, string>,
     *     controllers: list<string>,
     *     controller_files: list<string>,
     *     stylesheets: list<string>,
     *     php_classes: list<string>,
     *     capabilities: array<string, bool>,
     * }
     */
    private function scanRecipeFiles(
        string $root,
        string $name,
        array $manifest,
        array $resolved,
        callable $read,
        ComponentDocParser $docParser,
        PropsDeclarationParser $propsParser,
    ): array {
        $files = [];
        $sourceHashes = [];
        $controllers = [];
        $controllerFiles = [];
        $stylesheets = [];
        $phpClasses = [];
        $twigComponents = [];
        $appTemplates = [];
        $capabilities = [];
        $isLiveRecipe = false;
        foreach ($resolved['composer'] as $pkg) {
            if (str_starts_with($pkg, 'symfony/ux-live-component')) {
                $isLiveRecipe = true;
                $capabilities['live'] = true;
            }
        }

        $allEntries = [];
        $copyFiles = is_array($manifest['copy-files'] ?? null) ? $manifest['copy-files'] : [];
        foreach ($copyFiles as $source => $destination) {
            if (!is_string($source) || !is_string($destination)) {
                continue;
            }
            $sourcePrefix = trim($source, '/');
            $destPrefix = trim($destination, '/');
            $absolute = $root.'/'.$name.'/'.$sourcePrefix;
            if (!file_exists($absolute)) {
                continue;
            }
            $entries = [];
            if (is_file($absolute) && !is_link($absolute)) {
                $entries[] = [$name.'/'.$sourcePrefix, $destPrefix];
            } elseif (is_dir($absolute) && !is_link($absolute)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) {
                    if ($file->isLink() || !$file->isFile()) {
                        continue;
                    }
                    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($absolute) + 1));
                    $entries[] = [
                        $name.'/'.$sourcePrefix.'/'.$rel,
                        ('' !== $destPrefix ? $destPrefix.'/' : '').$rel,
                    ];
                }
            }
            usort($entries, static fn (array $a, array $b): int => strcmp($a[1], $b[1]));
            foreach ($entries as $entry) {
                $allEntries[] = $entry;
            }
        }

        // First pass: read copied files and inspect PHP classes for concrete #[AsLiveComponent] bindings,
        // abstract base classes, and statically declared #[LiveProp] inputs.
        $fileBytes = [];
        /** @var array<string, array{class: string, props: list<array<string, mixed>>}> $concreteLiveMeta */
        $concreteLiveMeta = [];
        $abstractBaseClass = null;
        /** @var list<array<string, mixed>> $abstractBaseProps */
        $abstractBaseProps = [];
        foreach ($allEntries as [$kitRelative, $destRelative]) {
            $bytes = $read($kitRelative);
            $fileBytes[$kitRelative] = $bytes;
            if (!str_starts_with($destRelative, 'src/') || !str_ends_with($destRelative, '.php')) {
                continue;
            }
            $code = '';
            foreach (token_get_all($bytes) as $token) {
                if (is_array($token) && (\T_COMMENT === $token[0] || \T_DOC_COMMENT === $token[0])) {
                    continue;
                }
                $code .= is_array($token) ? $token[1] : $token;
            }
            $ns = preg_match('/^\s*namespace\s+([^;]+);/m', $code, $nsMatch) ? trim($nsMatch[1]) : '';
            if (preg_match('/#\[AsLiveComponent\b([^\]]*)\]/s', $code, $attrMatch)) {
                $templatePath = null;
                $classShort = preg_match('/\bclass\s+([A-Za-z_]\w*)/', $code, $clsMatch) ? $clsMatch[1] : null;
                if (preg_match('/template\s*:\s*[\'"]([^\'"]+)[\'"]/', $attrMatch[1], $tplMatch)) {
                    $templatePath = 'templates/'.ltrim($tplMatch[1], '/');
                } elseif (null !== $classShort) {
                    $templatePath = 'templates/components/'.$classShort.'.html.twig';
                }
                if (null !== $templatePath && null !== $classShort) {
                    $fqcn = '' !== $ns ? $ns.'\\'.$classShort : $classShort;
                    $concreteLiveMeta[$templatePath] = [
                        'class' => $fqcn,
                        'props' => self::extractPhpLiveProps($bytes),
                    ];
                }
            } elseif (preg_match('/\babstract\s+class\s+([A-Za-z_]\w*)/', $code, $absMatch)) {
                $abstractBaseClass = '' !== $ns ? $ns.'\\'.$absMatch[1] : $absMatch[1];
                $abstractBaseProps = self::extractPhpLiveProps($bytes);
            }
        }

        foreach ($allEntries as [$kitRelative, $destRelative]) {
            $files[] = $destRelative;
            $bytes = $fileBytes[$kitRelative];
            $sourceHashes[$kitRelative] = hash('sha256', $bytes);

            if (preg_match('#(?:^|/)controllers/([a-z0-9_]+)_controller\.js$#', $destRelative, $match)) {
                $controllers[] = str_replace('_', '-', $match[1]);
                $controllerFiles[] = $destRelative;
                $capabilities['interactive'] = true;
            }
            if (str_ends_with($destRelative, '.css')) {
                $stylesheets[] = $destRelative;
                $capabilities['stylesheets'] = true;
            }
            if (str_starts_with($destRelative, 'src/') && str_ends_with($destRelative, '.php')) {
                $phpClasses[] = $destRelative;
                $capabilities['php-classes'] = true;
            }
            if (preg_match('#(?:^|/)templates/components/(.+)\.html\.twig$#', $destRelative, $match)) {
                $componentName = str_replace('/', ':', $match[1]);
                if (str_contains($bytes, 'ux:icon')) {
                    $capabilities['icons'] = true;
                }
                if (str_contains($bytes, 'data-turbo') || str_contains($bytes, 'turbo-frame')) {
                    $capabilities['turbo'] = true;
                }
                if (str_contains($bytes, 'form_theme') || str_contains($bytes, 'FormView')) {
                    $capabilities['form'] = true;
                }

                $declaration = $propsParser->parse($bytes);
                $hasDefaultByName = [];
                if (null !== $declaration) {
                    foreach ($declaration->props as $declared) {
                        $hasDefaultByName[$declared->name] = $declared->hasDefault;
                    }
                }

                $props = [];
                $blocks = [];
                $doc = $docParser->parse($bytes);
                foreach ($doc->blocks as $block) {
                    $blocks[] = [
                        'name' => $block->name,
                        'description' => $block->description,
                    ];
                }
                if ($isLiveRecipe && null === $declaration && !isset($concreteLiveMeta[$destRelative]) && null !== $abstractBaseClass) {
                    $appTemplate = [
                        'template' => $destRelative,
                        'kind' => 'live-component-base',
                        'base_class' => $abstractBaseClass,
                        'blocks' => $blocks,
                    ];
                    if ([] !== $abstractBaseProps) {
                        $appTemplate['props'] = $abstractBaseProps;
                    }
                    $appTemplates[] = $appTemplate;
                    continue;
                }
                foreach ($doc->props as $prop) {
                    $hasDefault = $hasDefaultByName[$prop->name] ?? (null !== $prop->default);
                    $entry = [
                        'name' => $prop->name,
                        'type' => $prop->type,
                        'description' => $prop->description,
                        'required' => !$hasDefault,
                    ];
                    if (null !== $prop->default) {
                        $entry['default'] = $prop->default;
                    } elseif ($hasDefault) {
                        $entry['default_generated'] = true;
                    }
                    $props[] = $entry;
                }

                $twigEntry = [
                    'name' => $componentName,
                    'template' => $destRelative,
                    'props' => $props,
                    'blocks' => $blocks,
                ];
                if (isset($concreteLiveMeta[$destRelative])) {
                    $twigEntry['php_class'] = $concreteLiveMeta[$destRelative]['class'];
                    $existingNames = array_fill_keys(array_column($props, 'name'), true);
                    foreach ($concreteLiveMeta[$destRelative]['props'] as $phpProp) {
                        if (!isset($existingNames[$phpProp['name']])) {
                            $twigEntry['props'][] = $phpProp;
                        }
                    }
                }
                $twigComponents[] = $twigEntry;
            }
        }

        if (in_array('form-theme', $resolved['recipes'], true) || 'form-theme' === $name) {
            $capabilities['form'] = true;
        }
        if (in_array('turbo', $resolved['recipes'], true) || 'turbo' === $name) {
            $capabilities['turbo'] = true;
        }

        $files = array_values(array_unique($files));
        sort($files, SORT_STRING);
        ksort($sourceHashes, SORT_STRING);
        $controllers = array_values(array_unique($controllers));
        sort($controllers, SORT_STRING);
        $controllerFiles = array_values(array_unique($controllerFiles));
        sort($controllerFiles, SORT_STRING);
        $stylesheets = array_values(array_unique($stylesheets));
        sort($stylesheets, SORT_STRING);
        $phpClasses = array_values(array_unique($phpClasses));
        sort($phpClasses, SORT_STRING);

        return [
            'twig_components' => $twigComponents,
            'app_templates' => $appTemplates,
            'files' => $files,
            'source_files_sha256' => $sourceHashes,
            'controllers' => $controllers,
            'controller_files' => $controllerFiles,
            'stylesheets' => $stylesheets,
            'php_classes' => $phpClasses,
            'capabilities' => $capabilities,
        ];
    }

    /**
     * Statically extracts public #[LiveProp] properties from a PHP component class without booting PHP code.
     *
     * @return list<array<string, mixed>>
     */
    private static function extractPhpLiveProps(string $phpSource): array
    {
        $tokens = token_get_all($phpSource);
        $count = count($tokens);
        $props = [];

        $inClass = false;
        $braceDepth = 0;
        $pendingDoc = null;
        $hasLiveProp = false;
        $livePropWritable = false;

        for ($i = 0; $i < $count; ++$i) {
            $token = $tokens[$i];
            if (is_array($token) && (\T_WHITESPACE === $token[0] || \T_COMMENT === $token[0])) {
                continue;
            }

            if (!$inClass) {
                if (is_array($token) && \T_CLASS === $token[0]) {
                    $inClass = true;
                }
                continue;
            }

            if ('{' === $token || (is_array($token) && (\T_CURLY_OPEN === $token[0] || \T_DOLLAR_OPEN_CURLY_BRACES === $token[0]))) {
                ++$braceDepth;
                if (1 === $braceDepth) {
                    $pendingDoc = null;
                    $hasLiveProp = false;
                    $livePropWritable = false;
                }
                continue;
            }
            if ('}' === $token) {
                --$braceDepth;
                if ($braceDepth <= 0) {
                    break;
                }
                if (1 === $braceDepth) {
                    $pendingDoc = null;
                    $hasLiveProp = false;
                    $livePropWritable = false;
                }
                continue;
            }
            if (1 !== $braceDepth) {
                continue;
            }

            if (is_array($token) && \T_DOC_COMMENT === $token[0]) {
                $pendingDoc = $token[1];
                continue;
            }

            if (is_array($token) && \T_ATTRIBUTE === $token[0]) {
                $attrText = '';
                $bracketDepth = 1;
                $parenDepth = 0;
                for ($j = $i + 1; $j < $count; ++$j) {
                    $next = $tokens[$j];
                    $text = is_array($next) ? $next[1] : $next;
                    if ('[' === $text) {
                        ++$bracketDepth;
                    } elseif (']' === $text) {
                        --$bracketDepth;
                        if (0 === $bracketDepth) {
                            $i = $j;
                            break;
                        }
                    } elseif ('(' === $text) {
                        ++$parenDepth;
                    } elseif (')' === $text) {
                        --$parenDepth;
                    }
                    $attrText .= $text;
                }
                if (1 === preg_match('/(?:^|,|\s)(?:\\\\?Symfony\\\\UX\\\\LiveComponent\\\\Attribute\\\\)?LiveProp\b(.*)/s', $attrText, $lpMatch)) {
                    $hasLiveProp = true;
                    if (1 === preg_match('/\bwritable\s*:\s*true\b/i', $lpMatch[1])) {
                        $livePropWritable = true;
                    }
                }
                continue;
            }

            if (is_array($token) && \T_PUBLIC === $token[0] && $hasLiveProp) {
                $typeParts = [];
                $propName = null;
                $defaultExpr = null;
                $aborted = false;
                for ($j = $i + 1; $j < $count; ++$j) {
                    $next = $tokens[$j];
                    if (is_array($next) && (\T_WHITESPACE === $next[0] || \T_COMMENT === $next[0] || \T_DOC_COMMENT === $next[0])) {
                        continue;
                    }
                    if (is_array($next) && in_array($next[0], [\T_FUNCTION, \T_CONST, \T_STATIC], true)) {
                        $aborted = true;
                        $i = $j;
                        break;
                    }
                    if (is_array($next) && \T_READONLY === $next[0]) {
                        continue;
                    }
                    if (is_array($next) && \T_VARIABLE === $next[0]) {
                        $propName = ltrim($next[1], '$');
                        // Scan for optional default expression until ';'
                        $foundEquals = false;
                        $exprParts = [];
                        for ($k = $j + 1; $k < $count; ++$k) {
                            $tail = $tokens[$k];
                            if (';' === $tail) {
                                $i = $k;
                                break;
                            }
                            if (!$foundEquals) {
                                if ('=' === $tail) {
                                    $foundEquals = true;
                                }
                                continue;
                            }
                            if (is_array($tail) && (\T_COMMENT === $tail[0] || \T_DOC_COMMENT === $tail[0])) {
                                continue;
                            }
                            $exprParts[] = is_array($tail) ? $tail[1] : $tail;
                        }
                        if ($foundEquals) {
                            $defaultExpr = trim((string) preg_replace('/\s+/', ' ', implode('', $exprParts)));
                        }
                        break;
                    }
                    $typeParts[] = is_array($next) ? $next[1] : $next;
                }

                if (!$aborted && null !== $propName) {
                    $phpType = trim(implode('', $typeParts));
                    if (str_starts_with($phpType, '?')) {
                        $phpType = substr($phpType, 1).'|null';
                    }
                    [$docDescription, $docVarType] = self::parsePhpDocBlock($pendingDoc);
                    $finalType = '' !== $docVarType && ('array' === $phpType || '' === $phpType || 'mixed' === $phpType)
                        ? $docVarType
                        : ('' !== $phpType ? $phpType : 'mixed');
                    $entry = [
                        'name' => $propName,
                        'type' => $finalType,
                        'description' => $docDescription,
                        'required' => null === $defaultExpr,
                        'source' => 'php-live-prop',
                    ];
                    if ($livePropWritable) {
                        $entry['writable'] = true;
                    }
                    if (null !== $defaultExpr) {
                        $entry['default'] = $defaultExpr;
                    }
                    $props[] = $entry;
                }

                $pendingDoc = null;
                $hasLiveProp = false;
                $livePropWritable = false;
                continue;
            }

            if (';' === $token || (is_array($token) && in_array($token[0], [\T_FUNCTION, \T_CONST, \T_PROTECTED, \T_PRIVATE, \T_USE], true))) {
                $pendingDoc = null;
                $hasLiveProp = false;
                $livePropWritable = false;
            }
        }

        return $props;
    }

    /** @return array{string, string} [description, @var type] */
    private static function parsePhpDocBlock(?string $doc): array
    {
        if (null === $doc || '' === trim($doc)) {
            return ['', ''];
        }
        $body = preg_replace('/^\/\*\*|\*\/$/', '', trim($doc)) ?? '';
        $descLines = [];
        $varType = '';
        foreach (explode("\n", $body) as $line) {
            $cleaned = trim((string) preg_replace('/^\s*\*\s?/', '', $line));
            if ('' === $cleaned) {
                continue;
            }
            if (1 === preg_match('/^@var\s+(.+)$/', $cleaned, $m)) {
                $rawVar = trim($m[1]);
                $depth = 0;
                $len = strlen($rawVar);
                $end = $len;
                for ($idx = 0; $idx < $len; ++$idx) {
                    $ch = $rawVar[$idx];
                    if ('<' === $ch || '{' === $ch || '(' === $ch) {
                        ++$depth;
                    } elseif ('>' === $ch || '}' === $ch || ')' === $ch) {
                        $depth = max(0, $depth - 1);
                    } elseif (0 === $depth && (' ' === $ch || "\t" === $ch)) {
                        $end = $idx;
                        break;
                    }
                }
                $varType = trim(substr($rawVar, 0, $end));
                continue;
            }
            if (str_starts_with($cleaned, '@')) {
                continue;
            }
            $descLines[] = $cleaned;
        }

        return [trim(implode(' ', $descLines)), $varType];
    }

    /**
     * Expands Toolkit `::: installation` and `::: api-reference` directives offline so agents reading
     * bundled READMEs see the exact pinned install command, dependencies, and parsed Twig/PHP props & blocks.
     *
     * @param array<string, mixed> $component
     */
    private function expandDirectives(string $content, string $name, array $component): string
    {
        $installLines = [
            '```bash',
            $component['install_command'],
            '```',
        ];
        $deps = $component['manifest']['dependencies'] ?? [];
        $bullets = [];
        if ([] !== ($deps['recipe'] ?? [])) {
            $bullets[] = '- **Recipes installed automatically:** `'.implode('`, `', $deps['recipe']).'`';
        }
        if ([] !== ($deps['composer'] ?? [])) {
            $bullets[] = '- **Composer packages:** `'.implode('`, `', $deps['composer']).'`';
        }
        if ([] !== ($deps['importmap'] ?? [])) {
            $bullets[] = '- **Importmap packages:** `'.implode('`, `', $deps['importmap']).'`';
        }
        if ([] !== $bullets) {
            $installLines[] = '';
            $installLines = [...$installLines, ...$bullets];
        }
        $installBlock = implode("\n", $installLines);

        $content = (string) preg_replace_callback(
            '/^::: installation[ \t]*(?=\r?$)(?:(\r?\n)\1[^\r\n]* <!-- recipe-source-note -->(?=\r?$))?/m',
            static fn (): string => $installBlock,
            $content,
        );

        $renderPropsTable = static function (array $props): array {
            $rows = ['| Prop | Type | Default | Description |', '| --- | --- | --- | --- |'];
            foreach ($props as $prop) {
                $default = $prop['required']
                    ? '_required_'
                    : (!empty($prop['default_generated']) ? '_generated_' : '`'.self::escapeTableCell((string) ($prop['default'] ?? '')).'`');
                $desc = trim((string) ($prop['description'] ?? ''));
                if (!empty($prop['writable'])) {
                    $desc = '' !== $desc ? $desc.' (writable LiveProp)' : 'Writable LiveProp.';
                }
                $rows[] = sprintf(
                    '| `%s` | `%s` | %s | %s |',
                    self::escapeTableCell((string) $prop['name']),
                    self::escapeTableCell((string) $prop['type']),
                    $default,
                    self::escapeTableCell($desc),
                );
            }
            $rows[] = '';

            return $rows;
        };

        $apiBlocks = [];
        foreach ($component['twig_components'] ?? [] as $twigComponent) {
            $section = ['### `<twig:'.$twigComponent['name'].'>`', ''];
            if (is_string($twigComponent['php_class'] ?? null) && '' !== $twigComponent['php_class']) {
                $section[] = sprintf('PHP-backed Live Component: `%s` (`#[LiveProp]` inputs).', $twigComponent['php_class']);
                $section[] = '';
            }
            if ([] !== ($twigComponent['props'] ?? [])) {
                $section = [...$section, ...$renderPropsTable($twigComponent['props'])];
            }
            if ([] !== ($twigComponent['blocks'] ?? [])) {
                $section[] = '| Block | Description |';
                $section[] = '| --- | --- |';
                foreach ($twigComponent['blocks'] as $block) {
                    $section[] = sprintf(
                        '| `%s` | %s |',
                        self::escapeTableCell($block['name']),
                        self::escapeTableCell($block['description']),
                    );
                }
                $section[] = '';
            }
            if ([] === ($twigComponent['props'] ?? []) && [] === ($twigComponent['blocks'] ?? [])) {
                $section[] = 'No declared props or blocks (`'.$twigComponent['template'].'`).';
                $section[] = '';
            }
            $apiBlocks[] = trim(implode("\n", $section));
        }

        foreach ($component['app_templates'] ?? [] as $appTemplate) {
            $section = ['### App-bound template: `'.$appTemplate['template'].'`', ''];
            if (is_string($appTemplate['base_class'] ?? null) && '' !== $appTemplate['base_class']) {
                $tplShort = preg_replace('#^templates/#', '', (string) $appTemplate['template']);
                $section[] = sprintf(
                    'Extend `%s` with `#[AsLiveComponent(template: \'%s\')]` in your application.',
                    $appTemplate['base_class'],
                    $tplShort,
                );
                $section[] = '';
            }
            if ([] !== ($appTemplate['props'] ?? [])) {
                $section = [...$section, ...$renderPropsTable($appTemplate['props'])];
            }
            if ([] !== ($appTemplate['blocks'] ?? [])) {
                $section[] = '| Block | Description |';
                $section[] = '| --- | --- |';
                foreach ($appTemplate['blocks'] as $block) {
                    $section[] = sprintf(
                        '| `%s` | %s |',
                        self::escapeTableCell($block['name']),
                        self::escapeTableCell($block['description']),
                    );
                }
                $section[] = '';
            }
            $apiBlocks[] = trim(implode("\n", $section));
        }

        $apiReplacement = [] !== $apiBlocks
            ? implode("\n\n", $apiBlocks)
            : 'No Twig component API reference declared for `'.$name.'`.';

        return (string) preg_replace_callback(
            '/^::: api-reference[ \t]*$/m',
            static fn (): string => $apiReplacement,
            $content,
        );
    }

    private static function escapeTableCell(string $value): string
    {
        return str_replace(["\r\n", "\r", "\n", '|'], [' ', ' ', ' ', '\\|'], trim($value));
    }

    /** @return array<string, string> */
    private static function listFiles(string $directory): array
    {
        if (is_link($directory)) {
            throw new RuntimeException('The generated bundle directory must not be a symbolic link: '.$directory);
        }
        $files = [];
        if (!is_dir($directory)) {
            return $files;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isLink()) {
                throw new RuntimeException('The generated bundle must not contain symbolic links: '.$file->getPathname());
            }
            if ($file->isFile()) {
                $files[substr($file->getPathname(), strlen($directory) + 1)] = $file->getPathname();
            }
        }
        ksort($files, SORT_STRING);

        return $files;
    }

    private function stripBundleOmitted(string $content): string
    {
        $stripped = preg_replace('/\n?<!--\s*bundle:omit:start\s*-->.*?<!--\s*bundle:omit:end\s*-->\n?/s', "\n", $content);
        if (null === $stripped) {
            throw new RuntimeException('Failed to strip repository-only sections from bundled reference.');
        }

        return preg_replace("/\n{3,}/", "\n\n", $stripped) ?? $stripped;
    }

    private function assertNoUnversionedAgentLinks(string $content, string $path): void
    {
        if (preg_match('~https://xormania\.github\.io/uxor/(?:llms(?:-full)?\.txt|recipes\.json)\b~i', $content, $match)) {
            throw new RuntimeException('Unversioned agent-instruction link is forbidden in bundled reference '.$path.': '.$match[0]);
        }
        if (preg_match('~https://(?:raw\.githubusercontent\.com/xormania/uxor/|github\.com/xormania/uxor/(?:blob|tree)/)(?:main|master|dev|HEAD)/[^\s<>\)]+~', $content, $match)) {
            throw new RuntimeException('Moving-branch repository link is forbidden in bundled reference '.$path.': '.$match[0]);
        }
    }

    /**
     * Links to another copied document stay relative, so they resolve inside the bundle. A relative link to any other
     * file of the kit repository, and a link to the kit on a moving branch (main, master, dev, HEAD), point at $ref.
     *
     * @param array<string, bool> $selected
     */
    private function rewriteLinks(string $content, string $path, string $root, string $ref, array $selected): string
    {
        $rewrite = function (string $target, bool $image = false) use ($path, $root, $ref, $selected): string {
            $target = preg_replace('~^(https://(?:raw\.githubusercontent\.com/xormania/uxor/|github\.com/xormania/uxor/(?:blob|tree)/))(?:main|master|dev|HEAD)/~', '${1}'.$ref.'/', $target);
            if ('' === $target || preg_match('~^(?:[a-zA-Z][a-zA-Z0-9+.-]*:|/|#)~', $target)) {
                return $target;
            }

            [$relative, $suffix] = preg_split('/(?=[?#])/', $target, 2) + [1 => ''];
            $parts = [];
            foreach (explode('/', ('.' === dirname($path) ? '' : dirname($path).'/').rawurldecode($relative)) as $part) {
                if ('' === $part || '.' === $part) {
                    continue;
                }
                if ('..' === $part) {
                    if ([] === $parts) {
                        throw new RuntimeException('Source documentation link escapes the kit: '.$path.' -> '.$target);
                    }
                    array_pop($parts);
                } else {
                    $parts[] = $part;
                }
            }
            $resolved = implode('/', $parts);
            // Pre-split kit releases (<= 0.3.7) link into packages/uxor/resources/uxor/docs/ from root guides.
            // Resolve indexed documents locally inside the bundle and other real kit docs at the pinned ref.
            $bundlePrefix = 'packages/uxor/resources/uxor/docs/';
            if (str_starts_with($resolved, $bundlePrefix)) {
                $key = substr($resolved, strlen($bundlePrefix));
                if (isset($selected[$key])) {
                    return str_repeat('../', substr_count($path, '/')).$key.$suffix;
                }
                if (file_exists($root.'/'.$key)) {
                    return self::REPOSITORY.'/'.(is_dir($root.'/'.$key) ? 'tree' : 'blob').'/'.$ref.'/'.$key.$suffix;
                }
            }
            if (isset($selected[$resolved])) {
                return $target;
            }
            if (!file_exists($root.'/'.$resolved)) {
                throw new RuntimeException('Source documentation link target is missing: '.$path.' -> '.$target);
            }
            if ($image && is_file($root.'/'.$resolved)) {
                return 'https://raw.githubusercontent.com/xormania/uxor/'.$ref.'/'.$resolved.$suffix;
            }

            return self::REPOSITORY.'/'.(is_dir($root.'/'.$resolved) ? 'tree' : 'blob').'/'.$ref.'/'.$resolved.$suffix;
        };

        $content = preg_replace_callback('/(!?)\[([^\]\n]*)\]\(([^\s)]+)\)/', static fn (array $match): string => $match[1].'['.$match[2].']('.$rewrite($match[3], '!' === $match[1]).')', $content);
        $content = preg_replace_callback('/^(\s*\[[^\]\n]+\]:\s*)(\S+)/m', static fn (array $match): string => $match[1].$rewrite($match[2]), $content);
        $content = $this->rewriteHtmlLinks($content, $rewrite);

        return preg_replace_callback('~https://(?:raw\.githubusercontent\.com/xormania/uxor/|github\.com/xormania/uxor/(?:blob|tree)/)(?:main|master|dev|HEAD)/[^\s<>)"\']+~', static fn (array $match): string => $rewrite($match[0]), $content);
    }

    /**
     * Rewrites relative and moving-branch HTML <a href="..."> and <img src="..."> targets outside fenced code blocks
     * and inline code spans.
     *
     * @param callable(string, bool=): string $rewrite
     */
    private function rewriteHtmlLinks(string $content, callable $rewrite): string
    {
        $segments = self::splitFencedCodeBlocks($content);
        foreach ($segments as &$segment) {
            if ($segment['fenced']) {
                continue;
            }
            $rewritten = preg_replace_callback(
                '/(?<!`)(`+)(?!`)(?:(?!\r?\n\r?\n).)*?(?<!`)\1(?!`)|<(a|img)(?=\s)((?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+)>/is',
                static function (array $match) use ($rewrite): string {
                    if (!isset($match[2]) || '' === $match[2]) {
                        return $match[0];
                    }
                    $tag = $match[2];
                    $isImage = 'img' === strtolower($tag);
                    $attribute = $isImage ? 'src' : 'href';
                    $attributes = preg_replace_callback(
                        '/(?<=\s)([a-zA-Z_:][a-zA-Z0-9_.:-]*)(?:(\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/',
                        static function (array $attrMatch) use ($rewrite, $attribute, $isImage): string {
                            if (strtolower($attrMatch[1]) !== $attribute || null === $attrMatch[2]) {
                                return $attrMatch[0];
                            }
                            if (null !== $attrMatch[3]) {
                                return $attrMatch[1].$attrMatch[2].'"'.$rewrite($attrMatch[3], $isImage).'"';
                            }
                            if (null !== $attrMatch[4]) {
                                return $attrMatch[1].$attrMatch[2]."'".$rewrite($attrMatch[4], $isImage)."'";
                            }

                            return $attrMatch[1].$attrMatch[2].$rewrite((string) $attrMatch[5], $isImage);
                        },
                        $match[3],
                        flags: PREG_UNMATCHED_AS_NULL,
                    );
                    if (null === $attributes) {
                        throw new RuntimeException('Failed to rewrite HTML attributes in bundled reference.');
                    }

                    return '<'.$tag.$attributes.'>';
                },
                $segment['text'],
            );
            if (null === $rewritten) {
                throw new RuntimeException('Failed to rewrite HTML links in bundled reference.');
            }
            $segment['text'] = $rewritten;
        }
        unset($segment);

        return implode('', array_column($segments, 'text'));
    }

    /**
     * Splits Markdown into alternating prose/HTML and fenced code block chunks, preserving exact bytes.
     *
     * @return list<array{fenced: bool, text: string}>
     */
    private static function splitFencedCodeBlocks(string $content): array
    {
        $lines = preg_split('/(?<=\n)/', $content, -1, PREG_SPLIT_NO_EMPTY);
        if (false === $lines) {
            return [['fenced' => false, 'text' => $content]];
        }

        $segments = [];
        $buffer = '';
        $fenceChar = null;
        $fenceLength = 0;

        foreach ($lines as $line) {
            $trimmedLine = rtrim($line, "\r\n");
            if (null === $fenceChar) {
                if (preg_match('/^ {0,3}(`{3,}|~{3,})(.*)$/', $trimmedLine, $match)) {
                    $marker = $match[1];
                    $info = $match[2];
                    if ('`' !== $marker[0] || !str_contains($info, '`')) {
                        if ('' !== $buffer) {
                            $segments[] = ['fenced' => false, 'text' => $buffer];
                            $buffer = '';
                        }
                        $fenceChar = $marker[0];
                        $fenceLength = strlen($marker);
                        $buffer = $line;
                        continue;
                    }
                }
                $buffer .= $line;
            } else {
                $buffer .= $line;
                if (preg_match('/^ {0,3}'.preg_quote($fenceChar, '/').'{'.$fenceLength.',}[ \t]*$/', $trimmedLine)) {
                    $segments[] = ['fenced' => true, 'text' => $buffer];
                    $buffer = '';
                    $fenceChar = null;
                    $fenceLength = 0;
                }
            }
        }

        if ('' !== $buffer) {
            $segments[] = ['fenced' => null !== $fenceChar, 'text' => $buffer];
        }

        return $segments;
    }

    private static function plain(string $text): string
    {
        return trim(str_replace(['`', '✦'], '', (string) preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text)));
    }
}
