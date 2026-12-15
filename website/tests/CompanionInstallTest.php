<?php

declare(strict_types=1);

namespace Minspec\Website\Tests;

use Dom\HTMLDocument;
use Minspec\Website\Website;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class CompanionInstallTest extends TestCase
{
    public function testPublishedInstallCommandsIncludeEveryStepFromTheGuide(): void
    {
        $root = dirname(__DIR__, 2);
        $site = new Website($root, '/uxor-companion', 'https://minspec.github.io/uxor-companion');
        $output = sys_get_temp_dir().'/companion-install-'.bin2hex(random_bytes(6));
        try {
            $site->build($output);
            $config = json_decode(file_get_contents($root.'/website/site.json'), true, flags: JSON_THROW_ON_ERROR);
            $command = $config['install']['command'];
            $catalog = json_decode(file_get_contents($output.'/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
            $home = HTMLDocument::createFromFile($output.'/index.html', LIBXML_NOERROR);
            $guide = file_get_contents($output.'/install.md');

            self::assertStringStartsWith('composer require symfony/twig-bundle ', $command);
            self::assertSame(2, substr_count($command, ' && composer config '));
            self::assertStringContainsString(" && composer require --dev 'minspec/uxor-companion:^", $command);
            self::assertSame($command, $home->querySelector('#install code')->textContent);
            self::assertSame($command, $catalog['installCommand']);
            self::assertStringContainsString("Install: `$command`", file_get_contents($output.'/llms.txt'));
            self::assertStringContainsString($command, str_replace([" \\\n    ", "\n"], ' ', $guide));
        } finally {
            (new Filesystem())->remove($output);
        }
    }
}
