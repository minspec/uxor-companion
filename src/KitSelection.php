<?php

declare(strict_types=1);

namespace Minspec\UXor;

/** The application's install target and the provenance of the metadata used to describe it. */
final readonly class KitSelection
{
    public array $kit;
    public ?array $mismatch;
    public string $consoleArg;

    public function __construct(array $config, array $metadata, ?array $bundledMetadata = null)
    {
        $bundledMetadata ??= $metadata;
        $metadataRepository = rtrim($metadata['repository'], '/');
        $source = trim($config['kit_source'] ?? $metadataRepository);
        $ref = $config['kit_ref'] ?? null;
        $repository = $source;
        if (1 === preg_match('~^(https?://[^/]+/.+?):([^:\s]+)$~', $source, $match) && Config::isValidKitRef($match[2])) {
            $repository = $match[1];
            $ref ??= $match[2];
        }
        $repository = rtrim($repository, '/');
        $sourceMismatch = $repository !== $metadataRepository;
        $refMismatch = null !== $ref && $ref !== $metadata['ref'];
        $target = $ref ?? ($sourceMismatch ? null : $metadata['ref']);
        $this->kit = [
            'repository' => $repository,
            'ref' => $target,
            'bundled_repository' => $bundledMetadata['repository'],
            'bundled_ref' => $bundledMetadata['ref'],
            'configured_source' => $source,
            'configured_ref' => $ref,
            'source_mismatch' => $sourceMismatch,
            'ref_mismatch' => $refMismatch,
            'metadata_repository' => $metadataRepository,
            'metadata_ref' => $metadata['ref'],
            'metadata_matches' => !$sourceMismatch && !$refMismatch,
        ];
        $this->mismatch = $this->kit['metadata_matches'] ? null : [
            'type' => $sourceMismatch && $refMismatch ? 'source_and_ref_mismatch' : ($sourceMismatch ? 'source_mismatch' : 'ref_mismatch'),
            'configured_source' => $source,
            'configured_ref' => $ref,
            'bundled_repository' => $bundledMetadata['repository'],
            'bundled_ref' => $bundledMetadata['ref'],
            'message' => null === $target
                ? 'Set extra.uxor.kit-ref for this source before installing. Check dependencies against that release.'
                : sprintf('Kit source or revision differs. Metadata describes %s:%s. Verify dependencies against the selected kit before installing.', $metadataRepository, $metadata['ref']),
        ];

        $console = ProjectPath::relative($config['paths']['console'] ?? 'bin/console');
        if (str_starts_with(ltrim($console), '-')) {
            $console = './'.$console;
        }
        $this->consoleArg = 1 === preg_match('/^[A-Za-z0-9._\/-]+$/D', $console) ? $console : escapeshellarg($console);
    }

    public function installCommand(string $recipe): ?string
    {
        if (null === $this->kit['ref']) {
            return null;
        }
        $spec = $this->kit['repository'].':'.$this->kit['ref'];
        $flag = 1 === preg_match('/^[A-Za-z0-9._:\/-]+$/D', $spec) && !str_starts_with($spec, '-')
            ? '--kit='.$spec
            : escapeshellarg('--kit='.$spec);

        return sprintf('php %s ux:install %s %s', $this->consoleArg, $recipe, $flag);
    }
}
