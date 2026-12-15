<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

// Run from the dist consumer. Mate's own validator accepts some invalid YAML.
require getcwd().'/vendor/autoload.php';

function skillDescription(string $path, string $name): string
{
    $contents = file_get_contents($path);
    if (false === $contents || !str_starts_with($contents, "---\n")) {
        throw new RuntimeException("Missing skill header in $path");
    }
    $end = strpos($contents, "\n---\n", 4);
    if (false === $end) {
        throw new RuntimeException("Unclosed skill header in $path");
    }

    try {
        $header = Yaml::parse(substr($contents, 4, $end - 4));
    } catch (ParseException $error) {
        $error->setParsedFile($path);
        throw $error;
    }
    if (($header['name'] ?? null) !== $name || !is_string($header['description'] ?? null) || '' === trim($header['description'])) {
        throw new RuntimeException("Expected name $name and a nonempty description in $path");
    }

    return $header['description'];
}

foreach (array_slice($argv, 1) as $name) {
    $installed = 'mate-'.$name;
    $description = skillDescription(".agents/skills/$installed/SKILL.md", $installed);
    $mirror = skillDescription(".claude/skills/$installed/SKILL.md", $installed);
    $source = skillDescription("vendor/minspec/uxor-companion/skills/$name/SKILL.md", $name);
    if ($source !== $description || $source !== $mirror) {
        throw new RuntimeException("Installed descriptions for $installed differ from the package");
    }
}
