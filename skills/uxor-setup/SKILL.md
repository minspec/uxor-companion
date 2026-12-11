---
name: uxor-setup
description: Use to prepare a Symfony application for UXor end to end: verify and apply Symfony prerequisites, initialize Mate and php-xor tooling, install the UXor theme and requested recipes, and verify static wiring.
---

# Set up UXor in a Symfony application

Follow the consuming application's instructions, authorized task and runtime. Preserve its configuration
and customized components.

## Procedure

1. **Locate the application runtime:** identify the project root (`--project-root` across apps/worktrees) and
   the PHP/Composer/Console invocation used by the application.
2. **Inspect before changing anything:** call `uxor_project` (or `vendor/bin/uxor inspect --format=json`) to read
   declared/locked/installed packages, `extra.uxor` path or `kit-source`/`kit-ref` overrides, and existing local
   UXor files without booting application code.
3. **Verify and apply missing Symfony prerequisites** (see `uxor://reference/INSTALL.md`):
   - Enable Symfony Flex contrib recipes before installing UXor Composer dependencies so
     `tales-from-a-dev/twig-tailwind-extra`'s bundle registers automatically:
     `composer config extra.symfony.allow-contrib true`.
   - Ensure required runtime UI packages are declared in `require` (never `require-dev`):
     `symfony/twig-bundle`, `symfony/ux-twig-component`, `symfony/asset-mapper`, `symfony/stimulus-bundle`,
     and `symfonycasts/tailwind-bundle` (run `php bin/console tailwind:init` keeping Tailwind v4 when Tailwind is
     not yet initialized).
   - Keep `xormania/uxor-companion`, `xormania/php-xor`, and `symfony/ux-toolkit` strictly in `require-dev`.
4. **Initialize Mate and bundled `php-xor` tooling when needed:**
   - Ensure Mate discovery is active (`vendor/bin/mate init` / `vendor/bin/mate discover --composer` if
     `mate/extensions.php` is absent).
   - When `xormania/php-xor` is installed (the default with `xormania/uxor-companion`; `auto-setup: false` keeps install
     read-only), inspect readiness with `php_xor_environment` and follow `mate-php-xor-setup` (`php_xor_setup`,
     applying with `--apply` only for authorized writes) to enable Mago static analysis, Serena, headless browser
     diagnostics, and Symfony Profiler defaults.
5. **Plan and install `theme` (plus initial recipes):**
   - Call `uxor_plan` with `theme` (and any initially requested recipes from `uxor_catalog`). Check `warnings`,
     `kit_mismatch`, and `dependencies.composer_incompatible` before executing commands.
   - Run the emitted `composer require`, `php bin/console ux:install <recipe> --kit=<source>:<version>`,
     `importmap:require`, and `ux:icons:lock` commands. Preserve the application's configured `kit-source`/`kit-ref`
     and never overwrite already-installed customized app components (`uxor_plan` emits zero `ux:install` commands
     for already-complete recipes).
   - Wire the application stylesheet (default `assets/styles/app.css`) with `@import 'tailwindcss';` followed by
     `@import './uxor.css';` (using the relative path reported by `uxor_plan` if `app-stylesheet` and `styles-dir`
     differ) before any dependent recipe stylesheet (`uxor-editor.css`, `uxor-dropzone.css`, `uxor-autocomplete.css`).
6. **Verify static wiring and hand off:** run `uxor_doctor` with `allInstalled: true` (or
   `vendor/bin/uxor doctor --all-installed --format=json`) to confirm zero misplaced `require-dev` packages and
   zero missing templates, controllers, shared `assets/lib/` modules, stylesheets, or PHP classes. For non-standard
   layouts, configure `extra.uxor.paths` or pass `--asset-profile=custom`. Then render the page and hand off to
   `mate-uxor-verify`.

## References

- `uxor://reference/FOR-AGENTS.md`, `uxor://reference/INSTALL.md`, `uxor://reference/<recipe>/README.md`
- `mate-php-xor-setup` (for Mago, Serena, headless browser diagnostics, and Symfony Profiler setup)
- Report the selected application/runtime, changes made, checks actually run, and any unresolved steps.
