<?php

declare(strict_types=1);

namespace Minspec\UXor;

/** Read the same recipe and package requirements for installation plans and wiring checks. */
final class RecipeDependencies
{
    /** @param array<string, array<string, mixed>> $components */
    public static function recipes(string $rootName, array $components): array
    {
        if (isset($components[$rootName]['resolved_dependencies']['recipes'])) {
            return $components[$rootName]['resolved_dependencies']['recipes'];
        }

        $visited = [];
        $queue = array_values($components[$rootName]['manifest']['dependencies']['recipe'] ?? []);
        while ([] !== $queue) {
            $dep = array_shift($queue);
            if ($dep === $rootName || isset($visited[$dep])) {
                continue;
            }
            $visited[$dep] = true;
            foreach ($components[$dep]['manifest']['dependencies']['recipe'] ?? [] as $next) {
                if (!isset($visited[$next])) {
                    $queue[] = $next;
                }
            }
        }
        $list = array_keys($visited);
        sort($list, SORT_STRING);

        return $list;
    }

    /** @return array<string, list<string>> Unique non-empty constraints for each required package. */
    public static function composer(array $components): array
    {
        $constraints = [];
        foreach ($components as $component) {
            foreach ($component['resolved_dependencies']['composer'] ?? $component['manifest']['dependencies']['composer'] ?? [] as $spec) {
                $parts = explode(':', (string) $spec, 2);
                $name = $parts[0];
                $constraint = trim($parts[1] ?? '');
                $constraints[$name] ??= [];
                if ('' !== $constraint && !in_array($constraint, $constraints[$name], true)) {
                    $constraints[$name][] = $constraint;
                }
            }
        }
        ksort($constraints, SORT_STRING);

        return $constraints;
    }
}
