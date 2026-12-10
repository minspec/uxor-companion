# Changelog

All notable changes to `xormania/uxor` (`uxor-companion`) are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versions use [Semantic Versioning](https://semver.org/)'s `X.Y.Z` format as Git tags, without a `v`.

Pre-split history for `xormania/uxor` releases `0.3.0` through `0.3.7` is preserved in the kit repository's
[0.3.7 changelog](https://github.com/xormania/uxor/blob/0.3.7/CHANGELOG.md). Standalone `xormania/uxor`
releases from `xormania/uxor-companion` use independent versioning starting at `0.1.0`.

## [Unreleased]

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

[Unreleased]: https://github.com/xormania/uxor-companion/compare/0.1.1...HEAD
[0.1.1]: https://github.com/xormania/uxor-companion/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/xormania/uxor-companion/releases/tag/0.1.0
