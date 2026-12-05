<?php

declare(strict_types=1);

namespace Xormania\UXor\Tests;

use PHPUnit\Framework\TestCase;
use Xormania\UXor\Config;

final class ConfigTest extends TestCase
{
    public function testDefaultsWorkWithoutExtraSection(): void
    {
        $config = Config::fromComposer([]);
        self::assertSame('auto', $config->assetProfile);
        self::assertSame(Config::DEFAULT_KIT_SOURCE, $config->kitSource);
        self::assertSame(Config::DEFAULT_COMPONENT_PATHS, $config->componentPaths);
        self::assertSame('importmap.php', $config->importmap);
        self::assertSame('assets/controllers', $config->controllersDir);
        self::assertSame('assets/styles/app.css', $config->appStylesheet);
    }

    public function testCustomPathsAndProfileAreConfigurable(): void
    {
        $config = Config::fromComposer([
            'extra' => [
                'uxor' => [
                    'asset-profile' => 'assetmapper',
                    'kit-source' => 'https://example.test/custom-uxor',
                    'component-paths' => ['ui/components', 'src/UI'],
                    'paths' => [
                        'importmap' => 'config/importmap.php',
                        'controllers-dir' => 'frontend/controllers',
                        'controllers-json' => 'frontend/controllers.json',
                        'styles-dir' => 'frontend/styles',
                        'app-stylesheet' => 'frontend/styles/main.css',
                        'bootstrap-js' => 'frontend/bootstrap.js',
                        'console' => 'bin/symfony-console',
                    ],
                ],
            ],
        ]);
        self::assertSame('assetmapper', $config->assetProfile);
        self::assertSame('https://example.test/custom-uxor', $config->kitSource);
        self::assertSame(['ui/components', 'src/UI'], $config->componentPaths);
        self::assertSame('config/importmap.php', $config->importmap);
        self::assertSame('frontend/controllers', $config->controllersDir);
        self::assertSame('frontend/styles/main.css', $config->appStylesheet);
    }

    public function testInvalidPathsAndProfilesAreRejected(): void
    {
        foreach ([
            ['extra' => ['uxor' => ['paths' => ['importmap' => '../escape.php']]]],
            ['extra' => ['uxor' => ['asset-profile' => 'webpack']]],
            ['extra' => ['uxor' => ['component-paths' => ['not-a-list' => 'templates']]]],
        ] as $composer) {
            try {
                Config::fromComposer($composer);
                self::fail('Expected invalid extra.uxor configuration to be rejected.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
