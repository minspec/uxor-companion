# Changelog

All notable changes to `minspec/uxor-companion` (formerly `xormania/uxor`) are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versions use [Semantic Versioning](https://semver.org/)'s `X.Y.Z` format as Git tags, without a `v`.

Pre-split history for `xormania/uxor` releases `0.3.0` through `0.3.7` is preserved in the kit repository's
[0.3.7 changelog](https://github.com/minspec/uxor/blob/0.3.7/CHANGELOG.md). Standalone companion releases
from `minspec/uxor-companion` (published as `xormania/uxor` through `0.1.3`) use independent versioning
starting at `0.1.0`.

## [Unreleased]

### Added

- `uxor doctor --static-only` and Mate's `staticOnly` report static issues separately from pending
  browser checks. Doctor now checks transitive recipe files and Composer requirements, identifies
  affected recipes and lists files that differ from the active kit reference.
- `diagnoseUxor(page)` checks rendered DataTables, modals, form errors, toast regions and tabs in
  Playwright tests.

### Changed

- `uxor plan` withholds install commands that would touch partial or unverified recipe copies and
  lists the files for review. It flags misplaced runtime packages in `require-dev` as incomplete.

## [0.2.1] - 2026-12-15

### Added

- `uxor snapshot:import` verifies an official kit snapshot against the application's release and
  SHA-256 pins. CLI and Mate read the same offline references from `.uxor/references/` across
  Composer reinstalls. Reimport the verified file on a fresh checkout.
- Doctor groups unknown checks by prerequisite, manual review, applicability and pending runtime
  verification. Read `data.unknown_counts` for the totals and `suggested_action` on each unknown
  finding for the next step. Failed or unknown checks still return exit code 2.

### Changed

- Companion 0.2.1 requires Symfony `^8.2` and Symfony UX Toolkit `^3.9`. The install command
  requires `symfony/twig-bundle:^8.2` and `symfony/ux-twig-component:^3.9` at runtime.
- Recipe guides and installation plans include Composer requirements declared in the kit's
  root manifest, even for recipes that declare no Composer packages of their own.
- Companion now requires Symple 0.2.1 or later in the 0.2 series. Symple runs development setup
  and Mate discovery by default. To keep manual setup,
  run `composer config --json extra.symple.auto-setup false` in the application before installing
  or updating. The plugin respects an existing opt-out. Review changes to root instructions,
  installed skills and development configuration after Composer runs.
- **For Mate integrations**, decode catalog, component and reference results under `untrusted_data`,
  including the catalog and reference resources. Read `untrusted_data.status` and
  `untrusted_data.data` before using suggested commands. Direct CLI and workflow responses
  still expose `status` and `data` at the top level.
- Catalog, component and reference now accept `--project-root`. Catalog and component install
  commands honor the same project settings as the planner. When the selected source or release
  differs from the available metadata, lookups report `incomplete` and the CLI exits 2. Check
  `data.kit.metadata_matches` before using dependency information. Set an explicit revision for
  a custom source to get install commands.
- The build skill checks existing Symfony features and UXor block inputs before recommending custom
  code. The authentication workflow shows how to reuse form blocks for username setup and sign-in.

### Fixed

- The bundled catalog and guides now use the published `minspec/uxor` 0.4.2 kit. Updating
  Companion preserves explicit application pins and previously copied recipes.
- The install guide puts runtime dependencies first so a fresh Symfony Flex application can boot
  after `composer install --no-dev`. It limits beta allowances to four Mate packages and covers
  initialization and discovery before the first Mate lookup.
- The setup and verification skill descriptions now parse as YAML after installation. Review local
  overrides for those two skills when upgrading.
- Stimulus detection recognizes both `assets/stimulus_bootstrap.js` and `assets/bootstrap.js`.
  If both exist, set `extra.uxor.paths.bootstrap-js` to the one the application imports.

## [0.2.0] - 2026-12-13

### Changed

- Migrated the GitHub organization, Composer package, PHP namespaces, upstream kit reference, and bundled
  developer-tooling dependency to `minspec`:
  - Renamed the Composer/Packagist package from `xormania/uxor` to `minspec/uxor-companion`
    (`https://github.com/minspec/uxor-companion`, `https://minspec.github.io/uxor-companion/`), keeping the
    `bin/uxor` executable unchanged.
  - Renamed PHP namespaces from `Xormania\UXor\` / `Xormania\UXor\Tests\` / `Xormania\UXor\Tools\` to
    `Minspec\UXor\` / `Minspec\UXor\Tests\` / `Minspec\UXor\Tools\` (and `website/` to
    `minspec/uxor-companion-website` under `Minspec\Website\`).
  - Updated the default upstream UXor kit repository from `https://github.com/xormania/uxor` to
    `https://github.com/minspec/uxor` across `Config`, `ReferenceGenerator`, `.github/workflows/sync-kit.yml`,
    and documentation.
  - Updated the bundled developer-tooling dependency from `xormania/php-xor:^0.1` to `minspec/symple:^0.2`
    (`allow-plugins.minspec/symple`, `extra.symple.auto-setup: false`, `vendor/bin/symple*`, `symple_*` tools,
    and `mate-symple-*` skills).
- Clarified `--no-dev` production behavior across documentation and package checks (`composer install --no-dev`
  omits development packages and binaries from production installs while `config.allow-plugins` and stability
  settings remain in `composer.json` and can be removed if dropping the package).
- Documented why `minimum-stability: beta` paired with `prefer-stable: true` is recommended while Symfony AI
  Mate 1.x is in beta (four `symfony/ai-*` `1.0.0-BETA1` packages across `minspec/uxor-companion` and
  `minspec/symple`), alongside the explicit 4-package `^1.0@beta` alternative for applications keeping
  `"minimum-stability": "stable"`.
- Updated the `dev/app` consumer harness lockfile (`dev/app/composer.lock`) to `minspec/symple` `0.2.0` and
  `symfony/ux-twig-component` `3.9.0`.

### Removed

- Dropped pre-`0.3.8` legacy controller diagnostics (`LEGACY_CONTROLLERS` / `legacy_controller_file`), Schema v2
  reference index fallbacks (`ReferenceBundle` now requires Schema v3), and pre-split `packages/uxor/` link-rewrite
  compatibility code in `tools/ReferenceGenerator.php`.

## [0.1.3] - 2026-12-11

### Changed

- Synchronized bundled offline UXor kit references (`resources/uxor/`) with published `xormania/uxor` `0.4.0`
  (`inputs_sha256` `7e2fb36bccc2034a0ea00fdb511eb543a42aed53200f41a7e0d64bc8c7e6e422`): picks up the `dashboard-home`
  `turbo` recipe dependency (so `uxor plan dashboard-home` resolves `turbo` and `symfony/ux-turbo:^3.5`
  automatically), the two-lane Quick Start across `README.md`, `INSTALL.md`, and `FOR-AGENTS.md`, updated `NOTICE`
  attribution, and `0.4.0`-pinned documentation links and install commands.
- Updated active `extra.uxor.kit-ref` configuration examples in `README.md` and `OPERATIONS.md` from `0.3.9` to
  `0.4.0`.
- Updated the `dev/app` consumer harness lockfile (`dev/app/composer.lock`) from `xormania/php-xor` `0.1.0` to `0.1.1`
  (and `byte-kitsune/mago-symfony-wiring` `v1.3.0` to `v1.3.1`).

## [0.1.2] - 2026-12-11

### Added

- All-in-one Symfony dev starter: `xormania/uxor` now requires `xormania/php-xor:^0.1` directly (bringing Mago static
  analysis, Serena MCP/LSP wiring, headless browser diagnostics, and Symfony/Monolog Mate extensions out of the box,
  while keeping `auto-setup: false`, zero install-time mutation, clean `--no-dev` removal, and Composer `replace`
  opt-out for minimal setups).
- Self-driving Mate skills (`uxor-setup`, `uxor-build`, `uxor-verify`) and `INSTRUCTIONS.md` covering Symfony
  prerequisites, `php-xor` setup, recipe planning/wiring, Mago static analysis, headless browser checks, and Symfony
  Profiler verification.
- Optional `extra.uxor.kit-ref` configuration and explicit `kit_mismatch` / `warnings` diagnostics in `uxor plan`
  whenever the application's configured `kit-source` or `kit-ref` differs from the bundled reference.
- Composer version constraint validation (`composer_incompatible` and `composer_unverified`) in `uxor plan` via
  `composer/semver`.
- Bidirectional static wiring checks in `uxor doctor`: verifies recipe Twig templates (`component_template_file`) and
  required shared `assets/lib/` / `src/UXor/` modules (such as `assets/lib/uxor-dialog.js` and
  `SafeAttributesExtension.php`) when dependent recipes are installed.
- Static PHP `#[LiveProp]` extraction in `tools/ReferenceGenerator.php` for concrete Live Components
  (`MarkdownEditor`) and abstract Live Component bases (`AbstractLiveDataTable`), plus `ships_controller` and
  `delegated_interactive_recipes` metadata so `--type=block --interactive=true` includes blocks delegating to
  interactive primitives (such as `danger-zone` and `faq-section`).

### Fixed

- `uxor plan` now emits zero `ux:install` commands when every requested recipe and transitive dependency is already
  present, preventing overwrite prompts against customized application components.
- `uxor doctor` now verifies UXor legacy markers inside pre-0.3.8 controller files before diagnosing
  `legacy_controller_file` or auto-selecting recipes in `--all-installed`, avoiding deletion advice on unrelated
  app-owned Stimulus controllers such as `assets/controllers/editor_controller.js`.
- `uxor plan` and `uxor doctor` now resolve CSS `@import` paths relative to `dirname(app-stylesheet)` and `styles-dir`,
  and `uxor plan` orders `uxor.css` ahead of dependent component stylesheets (`uxor-editor.css`, `uxor-dropzone.css`,
  `uxor-autocomplete.css`).
- `tools/ReferenceGenerator.php` now uses `preg_replace_callback` so literal currency amounts (`$48,250`, `$320.00`,
  `$49 / month`) in expanded API reference tables are never corrupted, and `tools/generate-reference.php` /
  `ReferenceGenerator::build()` now fail closed when Composer's autoloader or Symfony UX Toolkit parser classes are
  unavailable.
- `uxor plan` now accepts slash-containing Git refs (such as `release/0.4.0`) in inline `extra.uxor.kit-source`
  values, validated with `Config::isValidKitRef()`.
- Removed unused `carthage-software/mago` entries from `config.allow-plugins` (`carthage-software/mago` is a
  `library`, not a Composer plugin).
- Workflow guide fixes: `crud-resource-screens` now includes `layouts` in its proposed recipe sets, and
  `settings-and-team` renders only `<twig:SectionNav:Item>` children inside `{% block settings_nav %}`.

## [0.1.1] - 2026-12-09

### Added

- Bundled reference Schema v3 (`tools/ReferenceGenerator.php` & `resources/uxor/`) synchronized with UXor `0.3.9`
  (89 recipes, 24 blocks, 7 new interactive primitives, shared `dialog` module): records parsed `twig_components`
  (props with accurate requiredness and `default_generated` flags via `ComponentDocParser` + `PropsDeclarationParser`,
  plus blocks), `app_templates` (app-bound Live Component base templates such as `DataTableLive.html.twig`), copied
  `files`, `interaction` (controllers, stylesheets, PHP classes, capabilities), `resolved_dependencies`,
  `used_in_blocks`, and expands `::: installation` and `::: api-reference` directives offline in bundled READMEs.
- New `uxor_plan` Mate tool and `vendor/bin/uxor plan <recipes...>` command resolving transitive dependencies and
  emitting exact read-only `composer require`, `ux:install`, `importmap:require`, CSS `@import`, and
  `ux:icons:lock` commands using the configured `extra.uxor.paths.console` path.
- Structured `uxor_catalog` filters (`type`, `interactive`, `capability`) with inline metadata (`type`,
  `twig_components`, `interactive`, `capabilities`, `install_command`).
- Batch wiring verification via `uxor_doctor` (`allInstalled: true`) / `vendor/bin/uxor doctor --all-installed`,
  including partial-installation and legacy pre-`0.3.8` controller detection.
- Directory-indexed `resources/workflows/` with `uxor://workflows` discovery and five new practical workflow guides
  (`app-shell-dashboard`, `crud-resource-screens`, `auth-and-verification`, `settings-and-team`, `rich-forms`).
- Block-first fast path in `skills/uxor-build/SKILL.md`.

### Changed

- Replaced hardcoded pre-`0.3.8` controller lists in `ComponentWiring` with `index.json`-driven checks covering all
  `uxor_*_controller.js` controllers, stylesheets, and `src/UXor/` PHP classes, plus legacy `0.3.7` migration
  warnings (`legacy_controller_file`).
- Updated the `dev/` consumer harness (`dev/check-workflow.sh` and `dev/app/templates/`) for UXor `0.3.8+`
  `uxor_*` controllers and `form/uxor_layout.html.twig`.

### Fixed

- Removed vertical hover movement on documentation website buttons, cards, and links.

## [0.1.0] - 2026-12-07

### Added

- Standalone `xormania/uxor` Composer companion repository (`xormania/uxor-companion`) decoupled from the
  Symfony UX Toolkit kit repository.
- Configurable application paths and asset profile under `composer.json` `extra.uxor` (`asset-profile`,
  `kit-source`, `component-paths`, and `paths`).
- Bundled offline reference catalog (`resources/uxor/`) synchronized with the published `xormania/uxor` `0.3.7`
  kit release, plus the `customer-management` workflow and Mate skills (`uxor-setup`, `uxor-build`, `uxor-verify`).
- Maintainer reference sync (`tools/generate-reference.php`), generated CLI/install documentation checks
  (`tools/generate-command-guide.php`), and strict archive + consumer verification (`tools/check-package.py`).
- End-to-end customer workflow consumer harness (`dev/`) and Playwright verification suite.
- Static GitHub Pages documentation site (`website/`) with responsive navigation, SEO/AEO exports,
  and automated release and Pages deployment workflows.

### Changed

- Updated companion development tooling references and Composer `suggest` entries to `xormania/php-xor`.

[Unreleased]: https://github.com/minspec/uxor-companion/compare/0.2.1...HEAD
[0.2.1]: https://github.com/minspec/uxor-companion/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/minspec/uxor-companion/compare/0.1.3...0.2.0
[0.1.3]: https://github.com/minspec/uxor-companion/compare/0.1.2...0.1.3
[0.1.2]: https://github.com/minspec/uxor-companion/compare/0.1.1...0.1.2
[0.1.1]: https://github.com/minspec/uxor-companion/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/minspec/uxor-companion/releases/tag/0.1.0
