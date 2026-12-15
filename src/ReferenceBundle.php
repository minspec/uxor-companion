<?php

declare(strict_types=1);

namespace Minspec\UXor;

/** Reads the shipped references or a verified in-memory snapshot. */
final class ReferenceBundle
{
    private ?array $index = null;
    private ?array $snapshotFiles = null;

    public function withSnapshot(array $files): self
    {
        $bundle = clone $this;
        $bundle->index = self::decodeIndex($files['index.json'] ?? '');
        $bundle->snapshotFiles = $files;

        return $bundle;
    }

    public function documents(): array
    {
        return $this->index()['documents'];
    }

    public function __construct(
        private readonly string $directory = __DIR__.'/../resources/uxor',
        private readonly string $workflowDirectory = __DIR__.'/../resources/workflows',
    ) {
    }

    public function metadata(): array
    {
        return $this->index()['source'];
    }

    /** @return array<string, array<string, mixed>> */
    public function components(): array
    {
        return $this->index()['components'];
    }

    public function catalog(
        string $query = '',
        string $category = '',
        int $limit = 10,
        int $offset = 0,
        string $type = '',
        ?bool $interactive = null,
        string $capability = '',
        ?KitSelection $selection = null,
    ): array {
        if (!in_array($type, ['', 'component', 'block'], true)) {
            throw new \InvalidArgumentException('Type filter must be empty, component, or block.');
        }
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $needle = strtolower(trim($query));
        $capFilter = strtolower(trim($capability));
        $selection ??= new KitSelection([], $this->metadata());
        $items = [];
        foreach ($this->index()['components'] as $name => $component) {
            $summary = (string) ($component['summary'] ?? '');
            $kind = (string) ($component['category'] ?? '');
            $recipeType = (string) ($component['type'] ?? ($component['manifest']['type'] ?? 'component'));
            $isInteractive = (bool) ($component['interactive'] ?? false);
            $twigNames = array_values(array_map(
                static fn (array $tc): string => (string) ($tc['name'] ?? ''),
                is_array($component['twig_components'] ?? null) ? $component['twig_components'] : [],
            ));
            $capabilities = array_values(array_map(
                'strval',
                is_array($component['interaction']['capabilities'] ?? null) ? $component['interaction']['capabilities'] : [],
            ));

            if ('' !== $needle) {
                $haystack = strtolower($name.' '.$summary.' '.$kind.' '.implode(' ', $twigNames).' '.implode(' ', $capabilities));
                if (!str_contains($haystack, $needle)) {
                    continue;
                }
            }
            if ('' !== $category && $kind !== $category) {
                continue;
            }
            if ('' !== $type && $recipeType !== $type) {
                continue;
            }
            if (null !== $interactive && $isInteractive !== $interactive) {
                continue;
            }
            if ('' !== $capFilter && !in_array($capFilter, $capabilities, true)) {
                continue;
            }

            $item = [
                'name' => $name,
                'type' => $recipeType,
                'summary' => $summary,
                'category' => $kind,
                'interactive' => $isInteractive,
                'twig_components' => $twigNames,
                'capabilities' => $capabilities,
                'install_command' => $selection->installCommand($name),
                'documentation' => 'uxor://reference/'.$component['documentation'],
            ];
            $items[] = $item;
        }

        return [
            'items' => array_slice($items, $offset, $limit),
            'total' => count($items),
            'offset' => $offset,
            'limit' => $limit,
            'truncated' => count($items) > $offset + $limit,
            'next_offset' => count($items) > $offset + $limit ? $offset + $limit : null,
        ];
    }

    public function component(string $name, ?KitSelection $selection = null): array
    {
        $component = $this->index()['components'][$name] ?? null;
        if (!is_array($component)) {
            throw new \InvalidArgumentException(sprintf('Unknown UXor component "%s". Search the catalog first.', $name));
        }

        if (null !== $selection) {
            $component['install_command'] = $selection->installCommand($name);
        }

        return ['name' => $name] + $component + ['reference_uri' => 'uxor://reference/'.$component['documentation']];
    }

    public function document(string $path, int $offset = 0, int $limit = 12000): array
    {
        $document = $this->index()['documents'][$path] ?? null;
        if (!is_array($document)) {
            throw new \InvalidArgumentException('Unknown reference path. Use a document key from the catalog or component detail.');
        }

        return ['path' => $path, 'source_url' => $document['source_url']]
            + (null === $this->snapshotFiles
                ? $this->readDocument($this->directory, $document['path'], $offset, $limit, $document['sha256'])
                : $this->paginate($this->snapshotFiles[$document['path']], $offset, $limit));
    }

    /** @return list<array{name: string, title: string, summary: string, path: string, uri: string}> */
    public function workflows(): array
    {
        $root = realpath($this->workflowDirectory);
        if (false === $root || !is_dir($root)) {
            return [];
        }
        $entries = [];
        foreach (scandir($root) ?: [] as $entry) {
            if (!preg_match('/^([a-z0-9][a-z0-9-]*)\.md$/D', $entry, $match)) {
                continue;
            }
            $full = $root.DIRECTORY_SEPARATOR.$entry;
            if (is_link($full) || !is_file($full)) {
                continue;
            }
            $content = (string) file_get_contents($full);
            $title = $match[1];
            $summary = '';
            $blocks = preg_split('/\R\s*\R/', trim($content), 3) ?: [];
            if (isset($blocks[0]) && str_starts_with(ltrim($blocks[0]), '# ')) {
                $title = trim(substr(ltrim($blocks[0]), 2));
            }
            if (isset($blocks[1]) && !str_starts_with(ltrim($blocks[1]), '#')) {
                $summary = trim((string) preg_replace('/\s+/', ' ', $blocks[1]));
            }
            $entries[] = [
                'name' => $match[1],
                'title' => $title,
                'summary' => $summary,
                'path' => 'resources/workflows/'.$entry,
                'uri' => 'uxor://workflow/'.$match[1],
            ];
        }
        usort($entries, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $entries;
    }

    public function workflow(string $name, int $offset = 0, int $limit = 12000): array
    {
        $available = array_column($this->workflows(), 'name');
        if (1 !== preg_match('/^[a-z0-9][a-z0-9-]*$/D', $name) || !in_array($name, $available, true)) {
            $list = [] !== $available ? implode(', ', $available) : 'none';
            throw new \InvalidArgumentException('Unknown workflow. Available workflows: '.$list.'.');
        }
        $path = $name.'.md';

        return [
            'name' => $name,
            'source' => [
                'type' => 'uxor-authored',
                'package' => 'minspec/uxor-companion',
                'path' => 'resources/workflows/'.$path,
            ],
        ] + $this->readDocument($this->workflowDirectory, $path, $offset, $limit);
    }

    private function readDocument(string $directory, string $relativePath, int $offset, int $limit, ?string $expectedHash = null): array
    {
        $root = realpath($directory);
        $file = realpath($directory.'/'.$relativePath);
        if (false === $root || false === $file || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)) {
            throw new \RuntimeException('The packaged document is absent or outside its bundle.');
        }
        $content = file_get_contents($file);
        if (false === $content || (null !== $expectedHash && !hash_equals($expectedHash, hash('sha256', $content)))) {
            throw new \RuntimeException('The packaged reference does not match its index checksum.');
        }
        return $this->paginate($content, $offset, $limit);
    }

    private function paginate(string $content, int $offset, int $limit): array
    {
        if (1 !== preg_match('//u', $content)) {
            throw new \RuntimeException('The packaged document is not valid UTF-8.');
        }
        $offset = max(0, $offset);
        $limit = max(1, min(24000, $limit));
        while ($offset < strlen($content) && (ord($content[$offset]) & 0xC0) === 0x80) {
            ++$offset;
        }
        $chunk = substr($content, $offset, $limit);
        while ('' !== $chunk && 1 !== preg_match('//u', $chunk)) {
            $chunk = substr($chunk, 0, -1);
        }
        if ('' === $chunk && $offset < strlen($content)) {
            for ($size = 1; $size <= 4; ++$size) {
                $chunk = substr($content, $offset, $size);
                if (1 === preg_match('//u', $chunk)) {
                    break;
                }
            }
        }
        $next = $offset + strlen($chunk);

        return [
            'content' => $chunk,
            'sha256' => hash('sha256', $content),
            'offset' => $offset,
            'limit' => $limit,
            'total_bytes' => strlen($content),
            'truncated' => strlen($content) > $next,
            'next_offset' => strlen($content) > $next ? $next : null,
        ];
    }

    private function index(): array
    {
        if (null !== $this->index) {
            return $this->index;
        }
        $path = $this->directory.'/index.json';
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('The UXor reference bundle is unavailable. Reinstall minspec/uxor-companion.');
        }
        return $this->index = self::decodeIndex((string) file_get_contents($path));
    }

    private static function decodeIndex(string $contents): array
    {
        try {
            $index = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('The UXor reference index is invalid.', 0, $e);
        }
        if (!is_array($index) || 3 !== ($index['schema_version'] ?? null) || !is_array($index['source'] ?? null)
            || !is_string($index['source']['ref'] ?? null)
            || 1 !== preg_match('/^[a-f0-9]{64}$/D', (string) ($index['source']['inputs_sha256'] ?? ''))
            || !is_array($index['components'] ?? null) || !is_array($index['documents'] ?? null)) {
            throw new \RuntimeException('Unsupported UXor reference index schema.');
        }

        return $index;
    }
}
