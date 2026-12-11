#!/usr/bin/env php
<?php

declare(strict_types=1);

// Generates the package's bundled references (resources/uxor/) from a local checkout of xormania/uxor.
// --check regenerates into a temporary directory and compares it with the bundle byte for byte: it lists the stale
// files and fails, and never changes the bundle.

use Xormania\UXor\Tools\ReferenceGenerator;

$autoload = dirname(__DIR__).'/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Missing Composer autoloader ($autoload). Run `composer install` before generating references.\n");
    exit(1);
}
require $autoload;
require __DIR__.'/ReferenceGenerator.php';

$usage = "Usage: php tools/generate-reference.php --source=<kit-checkout> [--ref=<tag or branch, default: latest in CHANGELOG.md>] [--output=<dir>] [--check]\n";
$options = getopt('', ['source:', 'output:', 'ref:', 'check', 'help'], $rest);
if (isset($options['help']) || $rest < $argc) {
    fwrite(isset($options['help']) ? STDOUT : STDERR, $usage);
    exit(isset($options['help']) ? 0 : 2);
}
foreach (['source', 'output', 'ref'] as $name) {
    if (isset($options[$name]) && !is_string($options[$name])) {
        fwrite(STDERR, "--$name is given more than once.\n");
        exit(2);
    }
}
if (!isset($options['source'])) {
    fwrite(STDERR, $usage);
    exit(2);
}

$source = $options['source'];
$output = $options['output'] ?? dirname(__DIR__).'/resources/uxor';
$refOption = $options['ref'] ?? null;
$command = 'php tools/generate-reference.php --source=<kit-checkout>'.(null !== $refOption ? ' --ref='.$refOption : '');

$generator = new ReferenceGenerator();
$temporary = null;
$status = 0;
try {
    $files = $generator->build($source, $refOption);
    $index = json_decode($files['index.json'], true, 512, JSON_THROW_ON_ERROR);
    $ref = $index['source']['ref'];
    if (isset($options['check'])) {
        $temporary = sys_get_temp_dir().'/uxor-references-'.bin2hex(random_bytes(8));
        $generator->write($files, $temporary);
        $stale = ReferenceGenerator::compare($temporary, $output);
        if ([] !== $stale) {
            $lines = array_map(static fn (string $path, string $state): string => "  $state: $path", array_keys($stale), $stale);
            fwrite(STDERR, sprintf(
                "The bundled references are stale: %d files differ from the ones the inputs make.\n%s\nRegenerate them with `%s` and commit the result.\n",
                count($stale),
                implode("\n", $lines),
                $command,
            ));
            $status = 1;
        } else {
            fwrite(STDOUT, sprintf("Verified %d generated reference files: inputs %s, links at %s.\n", count($files), $index['source']['inputs_sha256'], $ref));
        }
    } else {
        $generator->write($files, $output);
        fwrite(STDOUT, sprintf("Wrote %d generated reference files: inputs %s, links at %s.\n", count($files), $index['source']['inputs_sha256'], $ref));
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage()."\n");
    $status = 1;
} finally {
    if (null !== $temporary && is_dir($temporary)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $entry) {
            $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($temporary);
    }
}

exit($status);
