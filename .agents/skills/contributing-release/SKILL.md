---
name: contributing-release
description: Use when preparing a minspec/uxor-companion release in minspec/uxor-companion or checking what merging a release PR triggers.
---

# Prepare a release

Follow [AGENTS.md](../../../AGENTS.md) and [CONTRIBUTING.md](../../../CONTRIBUTING.md#releases).

## Procedure

1. Confirm the release version (`X.Y.Z`) and timing with the maintainer — never invent a version number.
2. Confirm `resources/uxor/` is synced to the target published `minspec/uxor` kit release (`contributing-sync-kit`).
3. Move `CHANGELOG.md` entries under `## [Unreleased]` into `## [X.Y.Z]` and update compare links.
4. Run `composer run docs:generate`, `composer run docs:check`, `composer test`, website build/tests,
   `python3 tools/check-package.py --consumer --target-version X.Y.Z`, and
   `tools/release-plan.sh --dry-run --expect X.Y.Z`.
5. Show the `release-plan.sh --dry-run` output in the draft pull request (`release/X.Y.Z` against `main`).
   CI automatically enforces `tools/release-plan.sh --dry-run --ref HEAD --expect X.Y.Z` on `release/X.Y.Z`
   pull requests targeting `main`.
6. Know what merging into `main` starts: `CI` passes -> `.github/workflows/release.yml` verifies archive install,
   creates annotated tag `X.Y.Z`, publishes the GitHub Release (triggering Packagist auto-sync), and invokes
   `.github/workflows/pages.yml` to deploy the documentation site for `X.Y.Z`. Other merges and publishing
   older tagged versions leave Pages unchanged. A manual Pages run from `main` rebuilds the latest published
   stable release.
7. Never approve or merge your own pull request.
