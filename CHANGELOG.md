# Changelog

All notable changes to `xormania/uxor` (`uxor-companion`) are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versions use [Semantic Versioning](https://semver.org/)'s `X.Y.Z` format as Git tags, without a `v`.

Pre-split history for `xormania/uxor` releases `0.3.0` through `0.3.7` is preserved in the kit repository's
[0.3.7 changelog](https://github.com/xormania/uxor/blob/0.3.7/CHANGELOG.md). Standalone `xormania/uxor`
releases from `xormania/uxor-companion` use independent versioning starting at `0.1.0`.

## [Unreleased]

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

[Unreleased]: https://github.com/xormania/uxor-companion/compare/0.1.0...HEAD
[0.1.0]: https://github.com/xormania/uxor-companion/releases/tag/0.1.0
