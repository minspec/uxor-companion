<?php

declare(strict_types=1);

namespace Minspec\UXor;

/** One data-only artifact. The application's independent digest pin covers the commit, index and all documents. */
final readonly class ReferenceSnapshot
{
    private const MAX_BYTES = 16 * 1024 * 1024;
    private string $destination;
    public string $relativePath;
    public ReferenceBundle $bundle;
    public array $provenance;
    private string $bytes;

    public function __construct(ReferenceBundle $bundled, string $root, array $config, ?string $input = null)
    {
        $digest = $config['snapshot_sha256'] ?? throw new \InvalidArgumentException('Set extra.uxor.kit-ref and extra.uxor.snapshot-sha256 before importing a snapshot.');
        $this->relativePath = '.uxor/references/'.$digest.'.json';
        $this->destination = ProjectPath::writablePath($root, $this->relativePath);
        $file = $input ?? $this->destination;
        if ('' === $file || !stream_is_local($file) || str_contains($file, '://') || is_link($file) || !is_file($file)) {
            throw new \InvalidArgumentException('Expected a local snapshot file. Run uxor snapshot:import with the artifact for this application pin.');
        }
        $bytes = @file_get_contents($file, false, null, 0, self::MAX_BYTES + 1);
        if (false === $bytes || strlen($bytes) > self::MAX_BYTES || !hash_equals($digest, hash('sha256', $bytes))) {
            throw new \RuntimeException('Unreadable, oversized or mismatched snapshot. Reimport the verified file matching extra.uxor.snapshot-sha256.');
        }
        $snapshot = json_decode($bytes, true, 64, JSON_THROW_ON_ERROR);
        $files = $snapshot['files'] ?? null;
        if (1 !== ($snapshot['format'] ?? null) || !is_array($files) || !is_string($files['index.json'] ?? null)
            || !is_string($snapshot['commit'] ?? null) || 1 !== preg_match('/^[0-9a-f]{40}$/D', $snapshot['commit'])) {
            throw new \RuntimeException('Unsupported UXor snapshot format or missing commit.');
        }
        $bundle = $bundled->withSnapshot($files);
        $metadata = $bundle->metadata();
        if (Config::DEFAULT_KIT_SOURCE !== ($metadata['repository'] ?? null) || $config['kit_ref'] !== $metadata['ref']) {
            throw new \RuntimeException('The snapshot source and release must match the application kit selection.');
        }
        self::verifyFiles($bundle, $files);
        $this->bundle = $bundle;
        $this->provenance = ['sha256' => $digest, 'commit' => $snapshot['commit']];
        $this->bytes = $bytes;
    }

    private static function verifyFiles(ReferenceBundle $bundle, array $files): void
    {
        $documents = $bundle->documents();
        $components = $bundle->components();
        if (!$documents || !$components || count($files) !== count($documents) + 1) {
            throw new \RuntimeException('Expected a complete snapshot containing only the index and its documents.');
        }
        foreach ($documents as $key => $document) {
            $path = 'docs/'.$key;
            if ($path !== ProjectPath::relative($path) || $path !== ($document['path'] ?? null)
                || !is_string($files[$path] ?? null) || hash('sha256', $files[$path]) !== ($document['sha256'] ?? null)) {
                throw new \RuntimeException('A snapshot document is missing or does not match the index.');
            }
        }
        foreach ($components as $name => $component) {
            if (!is_string($name) || !preg_match('/^[a-z0-9][a-z0-9-]*$/D', $name)
                || !is_array($component['manifest'] ?? null) || !isset($documents[$component['documentation'] ?? ''])) {
                throw new \RuntimeException('Invalid snapshot component or missing recipe documentation.');
            }
            foreach ($component['resolved_dependencies']['recipes'] ?? $component['manifest']['dependencies']['recipe'] ?? [] as $dependency) {
                if (!isset($components[$dependency])) {
                    throw new \RuntimeException('Unknown snapshot recipe dependency.');
                }
            }
        }
    }

    /** Only the explicit import command writes. Readers never see a partial cache file. */
    public function install(string $vendorDirectory): array
    {
        if (str_starts_with($this->relativePath, $vendorDirectory.'/')) {
            throw new \RuntimeException('The snapshot directory must be outside the Composer vendor directory.');
        }
        if (is_file($this->destination) && filesize($this->destination) === strlen($this->bytes)
            && $this->provenance['sha256'] === hash_file('sha256', $this->destination)) {
            return [];
        }
        $directory = dirname($this->destination);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create the application snapshot directory.');
        }
        $temporary = $this->destination.'.'.bin2hex(random_bytes(8));
        $handle = @fopen($temporary, 'xb');
        if (false === $handle) {
            throw new \RuntimeException('Cannot stage the application snapshot.');
        }
        try {
            $written = fwrite($handle, $this->bytes);
            if (!fclose($handle) || strlen($this->bytes) !== $written || !@rename($temporary, $this->destination)) {
                throw new \RuntimeException('Cannot store the complete application snapshot.');
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        return [$this->relativePath];
    }
}
