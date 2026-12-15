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

            $runtime = "composer require 'symfony/twig-bundle:^8.2' 'symfony/ux-twig-component:^3.9'";
            self::assertStringStartsWith($runtime, $command);
            self::assertSame(2, substr_count($command, ' && composer config '));
            self::assertStringContainsString(" && composer require --dev 'minspec/uxor-companion:^", $command);
            $optOut = 'composer config --json extra.symple.auto-setup false';
            self::assertStringNotContainsString('auto-setup', $command);
            self::assertSame($optOut, $home->querySelector('#install p code')->textContent);
            self::assertSame($command, $home->querySelector('#install pre code')->textContent);
            foreach ([$guide, $home->querySelector('#install')->textContent] as $instructions) {
                self::assertStringContainsString($optOut, $instructions);
                self::assertStringContainsString($runtime, $instructions);
                self::assertLessThan(strpos($instructions, $runtime), strpos($instructions, $optOut));
            }
            self::assertSame($command, $catalog['installCommand']);
            self::assertStringContainsString("Install: `$command`", file_get_contents($output.'/llms.txt'));
            self::assertStringContainsString($command, str_replace([" \\\n    ", "\n"], ' ', $guide));
        } finally {
            (new Filesystem())->remove($output);
        }
    }
}
