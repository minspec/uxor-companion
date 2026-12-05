#!/usr/bin/env php
<?php

declare(strict_types=1);

use Symfony\Component\Console\Application as SymfonyApplication;
use Symfony\Component\Console\Input\InputDefinition;
use Xormania\UXor\Console\Application;
use Xormania\UXor\Tools\PackageInstallGuide;

$arguments = array_slice($argv, 1);
$usage = <<<'HELP'
    Usage: php tools/generate-command-guide.php [--check]

    Generate the CLI command reference in OPERATIONS.md and the Composer install snippet in README.md.
    With --check, report stale guides and exit with status 1 without writing to either file.
    HELP;
if (['--help'] === $arguments || ['-h'] === $arguments) {
    fwrite(STDOUT, $usage."\n");
    exit(0);
}
if ([] !== $arguments && ['--check'] !== $arguments) {
    fwrite(STDERR, $usage."\n");
    exit(2);
}

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
require __DIR__.'/PackageInstallGuide.php';

$readFile = static function (string $path): string {
    $contents = @file_get_contents($path);
    if (false === $contents) {
        throw new RuntimeException('Cannot read file: '.$path);
    }

    return $contents;
};

$operationsFile = $root.'/OPERATIONS.md';
$guide = $readFile($operationsFile);
$begin = '<!-- BEGIN UXOR COMMAND REFERENCE -->';
$end = '<!-- END UXOR COMMAND REFERENCE -->';
$start = strpos($guide, $begin);
$stop = strpos($guide, $end);
if (1 !== substr_count($guide, $begin) || 1 !== substr_count($guide, $end) || false === $start || false === $stop || $start >= $stop) {
    fwrite(STDERR, "OPERATIONS.md must have one ordered pair of command reference markers.\n");
    exit(1);
}

$application = new Application();
$commands = array_diff_key($application->all(), (new SymfonyApplication())->all());
ksort($commands);
$lines = [];
foreach ($commands as $name => $command) {
    if ($name !== $command->getName() || $command->isHidden()) {
        continue;
    }
    $lines[] = '### `'.$name.'`';
    $lines[] = '';
    $lines[] = $command->getDescription();
    $lines[] = '';
    $definition = $command->getDefinition();
    foreach ([...array_values($definition->getArguments()), ...array_values($definition->getOptions())] as $input) {
        $syntax = (new InputDefinition([$input]))->getSynopsis();
        $lines[] = '- `'.$syntax.'` — '.$input->getDescription();
    }
    $lines[] = '';
}

$offset = $start + strlen($begin);
$updatedOperations = substr_replace($guide, "\n\n".implode("\n", $lines)."\n", $offset, $stop - $offset);

$release = null;
$changelogPath = $root.'/CHANGELOG.md';
if (is_file($changelogPath)) {
    $changelog = $readFile($changelogPath);
    if (preg_match('~^## \[(\d+\.\d+\.\d+)\]~m', $changelog, $match)) {
        $release = $match[1];
    }
}
if (null === $release) {
    $indexPath = $root.'/resources/uxor/index.json';
    if (is_file($indexPath)) {
        $index = json_decode($readFile($indexPath), true, flags: JSON_THROW_ON_ERROR);
        $candidate = $index['source']['ref'] ?? null;
        if (is_string($candidate) && 1 === preg_match('/^\d+\.\d+\.\d+$/D', $candidate)) {
            $release = $candidate;
        }
    }
}
if (null === $release) {
    fwrite(STDERR, "Cannot determine package release version from CHANGELOG.md or resources/uxor/index.json.\n");
    exit(1);
}

$readmeFile = $root.'/README.md';
$composer = json_decode($readFile($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$lockPath = $root.'/composer.lock';
$lock = is_file($lockPath) ? json_decode($readFile($lockPath), true, flags: JSON_THROW_ON_ERROR) : null;
$updatedReadme = PackageInstallGuide::render($readFile($readmeFile), $composer, $lock, $release);

$targets = [
    'CLI command reference' => [$operationsFile, $updatedOperations],
    'package install guide' => [$readmeFile, $updatedReadme],
];

$status = 0;
foreach ($targets as $name => [$target, $expected]) {
    if (is_file($target) && $readFile($target) === $expected) {
        continue;
    }
    if (['--check'] === $arguments) {
        fwrite(STDERR, "Stale $name. Run php tools/generate-command-guide.php.\n");
        $status = 1;
    } elseif (false === file_put_contents($target, $expected)) {
        fwrite(STDERR, "Cannot write $target.\n");
        exit(1);
    }
}
exit($status);
