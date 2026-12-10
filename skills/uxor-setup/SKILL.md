---
name: uxor-setup
description: Use when configuring UXor recipes, installing UXor components with Symfony UX Toolkit, or diagnosing UXor component wiring in a consuming Symfony application.
---

# Set up UXor components in an application

Follow the consuming application's instructions, authorized task and runtime. Preserve its configuration
and customized components.

## Procedure

1. Identify the application root and PHP/Composer invocation. Select `--project-root` explicitly across
   applications or worktrees.
2. Inspect the application with `uxor_project` (or `vendor/bin/uxor inspect --format=json`) to read declared
   packages, `extra.uxor` path overrides and existing local component files without booting application code.
3. Search `uxor_catalog` with `query` or `type`/`interactive`/`capability` filters (continue with `data.next_offset`),
   run `uxor_plan` (or `vendor/bin/uxor plan <recipes...> --format=json`) to resolve transitive dependencies and
   missing packages/CSS/icons in one pass, and inspect `uxor_component` / `uxor://reference/<recipe>/README.md`.
4. Install selected components using Symfony UX Toolkit at the application's chosen kit release:
   `php bin/console ux:install <recipe> --kit=https://github.com/xormania/uxor:<version>`.
   Complete the recipe's Composer, importmap, CSS, icon lock (`ux:icons:lock`), and controller requirements.
   Keep runtime component dependencies in `require`; keep `symfony/ux-toolkit` and `xormania/uxor` in `require-dev`.
5. Run `uxor_doctor` with `allInstalled: true` (or `vendor/bin/uxor doctor --all-installed --format=json` /
   `--component=<recipe>`) to verify static dependency placement and AssetMapper/stylesheet/controller/PHP wiring.
   For non-standard layouts, configure `extra.uxor.paths` or pass `--asset-profile=custom`.
6. Render and exercise the installed component through the served application, then hand off to `mate-uxor-verify`.

## References

- `uxor://reference/FOR-AGENTS.md`, `uxor://reference/INSTALL.md`, `uxor://reference/<recipe>/README.md`
- If `xormania/php-xor` is installed, use `mate-php-xor-setup` for Mago, Serena, browser diagnostics
  and Symfony profiler configuration.
- Report the selected application/runtime, changes made, checks actually run and unresolved steps.
