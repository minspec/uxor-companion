<?php

declare(strict_types=1);

// Run from the clean production application after installing its lock file without development packages.
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;

require 'vendor/autoload.php';

(new Dotenv())->bootEnv('.env');
$kernel = new App\Kernel('prod', false);
foreach (['/ready' => 200, '/test-only' => 404, '/_profiler/' => 404] as $path => $expected) {
    $request = Request::create($path);
    $response = $kernel->handle($request);
    if ($expected !== $response->getStatusCode()) {
        throw new RuntimeException(sprintf('%s expected HTTP %d, got %d.', $path, $expected, $response->getStatusCode()));
    }
    if ('/ready' === $path && '<p>Production ready</p>' !== trim($response->getContent())) {
        throw new RuntimeException('The production page did not render the Twig component.');
    }
    $kernel->terminate($request, $response);
}
$kernel->shutdown();
