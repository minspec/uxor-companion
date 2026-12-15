<?php

declare(strict_types=1);

namespace Minspec\UXor\Tools;

/** Render the application install command from the same release metadata Composer resolves. */
final class PackageInstallGuide
{
    public static function render(string $markdown, array $package, ?array $lock, string $release): string
    {
        $start = '<!-- package-install:start -->';
        $end = '<!-- package-install:end -->';
        if (1 !== substr_count($markdown, $start) || 1 !== substr_count($markdown, $end) || strpos($markdown, $end) < strpos($markdown, $start)) {
            throw new \RuntimeException('The package README needs one ordered pair of package-install markers.');
        }

        $requirements = 'Requires PHP `'.$package['require']['php'].'`';
        if (isset($package['require']['composer'])) {
            $requirements .= ' and Composer `'.$package['require']['composer'].'`';
        }
        $command = self::command($package, $lock, $release, multiline: true);
        $block = "\n\n".$requirements.".\n\n```sh\n".$command."\n```\n\n";

        return substr($markdown, 0, strpos($markdown, $start) + strlen($start)).$block.substr($markdown, strpos($markdown, $end));
    }

    public static function command(array $package, ?array $lock, string $release, bool $multiline = false): string
    {
        // Composer ignores the library's stability policy in consumers. The application
        // opts in to beta releases only for the Mate packages required by this starter.
        $consumer = json_decode(file_get_contents(__DIR__.'/consumer-requirements.json'), true, flags: JSON_THROW_ON_ERROR);
        $settings = [];
        if ('composer-plugin' === ($package['type'] ?? null)) {
            $settings[] = 'composer config '.escapeshellarg('allow-plugins.'.$package['name']).' true';
        }
        if (null !== $lock) {
            foreach ($lock['packages'] ?? [] as $dependency) {
                $name = $dependency['name'] ?? null;
                if (is_string($name) && 'composer-plugin' === ($dependency['type'] ?? null) && true === ($package['config']['allow-plugins'][$name] ?? false)) {
                    $settings[] = 'composer config '.escapeshellarg('allow-plugins.'.$name).' true';
                }
            }
        } else {
            $plugins = $package['config']['allow-plugins'] ?? [];
            if (is_array($plugins)) {
                ksort($plugins, SORT_STRING);
                foreach ($plugins as $name => $allowed) {
                    if (is_string($name) && true === $allowed && isset($package['require'][$name])) {
                        $settings[] = 'composer config '.escapeshellarg('allow-plugins.'.$name).' true';
                    }
                }
            }
        }

        $runtime = array_map(
            static fn (string $requirement): string => str_contains($requirement, ':') ? escapeshellarg($requirement) : $requirement,
            $consumer['require'],
        );
        $commands = ['composer require '.implode(' ', $runtime), ...$settings];
        $install = 'composer require --dev '.escapeshellarg($package['name'].':^'.$release);
        foreach ($consumer['require-dev'] as $name => $constraint) {
            $install .= ($multiline ? " \\\n    " : ' ').escapeshellarg($name.':'.$constraint);
        }
        $commands[] = $install;

        return implode($multiline ? " &&\n" : ' && ', $commands);
    }
}
