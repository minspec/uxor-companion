---
name: uxor-setup
description: "Use to prepare a Symfony application for UXor end to end: verify and apply Symfony prerequisites, initialize Mate and symple tooling, install the UXor theme and requested recipes, and verify static wiring."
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
3. **Verify and apply missing Symfony prerequisites.**
   - Check that the application uses Symfony `^8.2` and Symfony UX Toolkit `^3.9`.
     Follow `vendor/minspec/uxor-companion/README.md` for Companion's Composer requirements and plugin
     approvals. Symple 0.2.1 runs setup and Mate discovery by default. If the application needs manual
     setup or maintains its own root instructions, run `composer config --json extra.symple.auto-setup false`
     before installing or updating. Preserve an explicit opt-out.
   - Use `uxor://reference/INSTALL.md` for the bundled kit's recipes. Its Companion commands may predate
     the installed package.
   - Check `config/bundles.php`. When Flex enables MonologBundle in production, keep
     `symfony/monolog-bundle` in `require` so a clean production install can load it.
   - Enable Symfony Flex contrib recipes before installing UXor Composer dependencies so
     `tales-from-a-dev/twig-tailwind-extra`'s bundle registers automatically:
     `composer config extra.symfony.allow-contrib true`.
   - Ensure required runtime UI packages are declared in `require` (never `require-dev`):
     `symfony/twig-bundle:^8.2`, `symfony/ux-twig-component:^3.9`, `symfony/asset-mapper:^8.2`,
     `symfony/stimulus-bundle:^3.9`, `symfony/ux-turbo:^3.9`,
     and `symfonycasts/tailwind-bundle` (run `php bin/console tailwind:init` keeping Tailwind v4 when Tailwind is
     not yet initialized).
   - Keep `minspec/uxor-companion`, `minspec/symple`, and `symfony/ux-toolkit` strictly in `require-dev`.
4. **Check Mate and Symple.**
   - Review the changes made by Flex, Symple and Mate, including `AGENTS.md`, `CLAUDE.md` and installed
     skills. Verify discovery with `vendor/bin/mate tools:call uxor_catalog --query=kbd --format=json`.
   - For a manual installation, follow the discovery steps in `vendor/minspec/uxor-companion/README.md`
     only when authorized. Inspect readiness with `vendor/bin/symple environment --format=json` and
     follow `mate-symple-setup` when available. Preview changes with `vendor/bin/symple setup` and use
     `--apply` only for authorized writes.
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
- `mate-symple-setup` (for Mago, Serena, headless browser diagnostics, and Symfony Profiler setup)
- Report the selected application/runtime, changes made, checks actually run, and any unresolved steps.
