<?php

declare(strict_types=1);

namespace Minspec\UXor;

use Composer\Semver\Intervals;
use Composer\Semver\Semver;
use Composer\Semver\VersionParser;

/** Composer evidence for one project inspection. No autoloaders or application PHP are evaluated. */
final readonly class ComposerRequirements
{
    private array $require;
    private array $requireDev;
    private array $installed;
    private array $production;
    private array $development;
    public bool $hasLock;
    public bool $hasInstalledMetadata;

    public function __construct(string $root, string $vendor, ?array $composer = null)
    {
        $composer ??= self::readJson($root.'/composer.json');
        $this->require = $composer['require'] ?? [];
        $this->requireDev = $composer['require-dev'] ?? [];
        $installedPath = $root.'/'.$vendor.'/composer/installed.json';
        $this->hasInstalledMetadata = is_file($installedPath);
        $installed = $this->hasInstalledMetadata ? self::readJson($installedPath) : [];
        $this->installed = self::versions($installed['packages'] ?? $installed);
        $lock = is_file($root.'/composer.lock') ? self::readJson($root.'/composer.lock') : [];
        $this->hasLock = is_array($lock['packages'] ?? null);
        $this->production = self::versions($lock['packages'] ?? []);
        $this->development = self::versions($lock['packages-dev'] ?? []);
    }

    public static function fromProject(array $project): self
    {
        return $project['composer_requirements'] ?? new self($project['root'], $project['vendor_directory'] ?? 'vendor');
    }

    public function package(string $name): array
    {
        $placement = isset($this->require[$name]) ? 'require' : (isset($this->requireDev[$name]) ? 'require-dev' : null);

        return [
            'declared_in' => $placement,
            'constraint' => $this->require[$name] ?? $this->requireDev[$name] ?? null,
            'installed_version' => $this->installed[$name] ?? null,
            'locked_version' => $this->production[$name] ?? $this->development[$name] ?? null,
        ];
    }

    public function lockedIn(string $name): ?string
    {
        return isset($this->production[$name]) ? 'packages' : (isset($this->development[$name]) ? 'packages-dev' : null);
    }

    /**
     * @param list<string> $constraints
     *
     * @return array{incompatible: list<array>, unverified: list<array>}
     */
    public function issues(string $name, array $constraints): array
    {
        $package = $this->package($name);
        $declared = $package['constraint'];
        $versions = array_unique(array_filter([$package['installed_version'], $package['locked_version']], 'is_string'));
        $parser = new VersionParser();
        $incompatible = [];
        $unverified = [];
        foreach ($constraints as $required) {
            $evidence = [
                'package' => $name,
                'required' => $required,
                'declared' => $declared,
                'resolved_version' => $package['installed_version'] ?? $package['locked_version'],
            ];
            try {
                $requiredObj = $parser->parseConstraints($required);
            } catch (\UnexpectedValueException) {
                $unverified[] = $evidence + ['reason' => sprintf('Could not parse recipe constraint "%s".', $required)];
                continue;
            }

            // An up-to-date vendor tree can hide a stale production lock, and vice versa.
            foreach ($versions as $version) {
                $evidence['resolved_version'] = $version;
                try {
                    if (!Semver::satisfies($version, $required)) {
                        $incompatible[] = $evidence + ['reason' => sprintf('Installed/locked %s (%s) does not satisfy required constraint "%s".', $name, $version, $required)];
                        continue 2;
                    }
                } catch (\UnexpectedValueException) {
                    $unverified[] = $evidence + ['reason' => sprintf('Could not verify version "%s" of %s against "%s".', $version, $name, $required)];
                }
            }
            if (null === $declared) {
                continue;
            }
            try {
                $declaredObj = $parser->parseConstraints($declared);
                if (!Intervals::haveIntersections($requiredObj, $declaredObj)) {
                    $incompatible[] = $evidence + ['reason' => sprintf('Declared require constraint "%s" for %s cannot satisfy required "%s".', $declared, $name, $required)];
                } elseif ([] === $versions && !Intervals::isSubsetOf($declaredObj, $requiredObj)) {
                    $unverified[] = $evidence + ['reason' => sprintf('Declared constraint "%s" for %s permits versions outside "%s" and no installed/locked version was available to verify.', $declared, $name, $required)];
                }
            } catch (\UnexpectedValueException) {
                if ([] === $versions) {
                    $unverified[] = $evidence + ['reason' => sprintf('Could not statically verify declared constraint "%s" for %s against required "%s".', $declared, $name, $required)];
                }
            }
        }

        return compact('incompatible', 'unverified');
    }

    /** @return array<string, string> */
    private static function versions(array $packages): array
    {
        $versions = [];
        foreach ($packages as $package) {
            if (is_string($package['name'] ?? null) && is_string($package['version'] ?? null)) {
                $versions[$package['name']] = $package['version'];
            }
        }

        return $versions;
    }

    public static function readJson(string $file): array
    {
        if (!is_readable($file) || filesize($file) > 16 * 1024 * 1024) {
            throw new \RuntimeException('Project JSON file is unreadable or exceeds 16 MiB: '.$file);
        }
        try {
            $value = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('Invalid project JSON: '.$file, 0, $e);
        }
        if (!is_array($value)) {
            throw new \RuntimeException('Expected JSON object or package list: '.$file);
        }

        return $value;
    }
}
