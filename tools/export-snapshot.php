#!/usr/bin/env php
<?php

declare(strict_types=1);

use Minspec\UXor\Tools\ReferenceGenerator;
use Symfony\Component\Process\Process;

$usage = "Usage: php tools/export-snapshot.php --source=<clean-kit-checkout> --ref=X.Y.Z --commit=<full-sha> --output=<new-file>\n";
$options = getopt('', ['source:', 'ref:', 'commit:', 'output:', 'help'], $rest);
if (isset($options['help'])) {
    fwrite(STDOUT, $usage);
    exit(0);
}
foreach (['source', 'ref', 'commit', 'output'] as $name) {
    if ($rest < $argc || !is_string($options[$name] ?? null) || '' === $options[$name]) {
        fwrite(STDERR, $usage);
        exit(2);
    }
}

require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/ReferenceGenerator.php';

try {
    $source = realpath($options['source']);
    $ref = $options['ref'];
    $commit = $options['commit'];
    if (false === $source || !is_dir($source) || !preg_match('/^\d+\.\d+\.\d+$/D', $ref) || !preg_match('/^[0-9a-f]{40}$/D', $commit)) {
        throw new InvalidArgumentException($usage);
    }

    $git = static function (string ...$args) use ($source): string {
        $process = new Process([
            'git', '--no-optional-locks', '--no-replace-objects', '-c', 'core.hooksPath=/dev/null',
            '-c', 'core.fsmonitor=false', ...$args,
        ], $source);

        return rtrim($process->mustRun()->getOutput(), "\n");
    };
    if ($source !== $git('rev-parse', '--show-toplevel')
        || $commit !== $git('rev-parse', '--verify', 'HEAD')
        || $commit !== $git('rev-parse', '--verify', "refs/tags/$ref^{commit}")) {
        throw new RuntimeException('The kit checkout root, HEAD and release tag must match the supplied source and commit.');
    }
    // The generator reads the filesystem, including files outside Git's usual status report.
    if ('' !== $git('status', '--porcelain=v1', '--ignored', '--untracked-files=all')) {
        throw new RuntimeException('Use a clean release checkout without untracked or ignored files.');
    }
    foreach (explode("\0", $git('ls-files', '-v', '-z')) as $entry) {
        if ('' !== $entry && !str_starts_with($entry, 'H ')) {
            throw new RuntimeException('Use a full checkout without hidden index entries.');
        }
    }

    $files = (new ReferenceGenerator())->build($source, $ref);
    $snapshot = json_encode(
        ['format' => 1, 'commit' => $commit, 'files' => $files],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    )."\n";

    $directory = realpath(dirname($options['output']));
    if (false === $directory || $source === $directory || str_starts_with($directory, $source.DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Choose an existing output directory outside the kit checkout.');
    }
    $output = $directory.DIRECTORY_SEPARATOR.basename($options['output']);
    $handle = @fopen($output, 'xb');
    if (false === $handle) {
        throw new RuntimeException('Cannot create the snapshot. Choose a new file in a writable directory.');
    }
    $written = fwrite($handle, $snapshot);
    if (!fclose($handle) || strlen($snapshot) !== $written) {
        unlink($output);
        throw new RuntimeException('Could not write the complete snapshot.');
    }
    fwrite(STDOUT, hash('sha256', $snapshot).'  '.$output."\n");
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
