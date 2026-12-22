# Contributing to `minspec/uxor-companion`

Use feature branches (`type/short-topic`) and pull requests against `main`. Commit and pull request titles
follow `type(scope): verb and outcome` with an optional scope and at most 72 characters.

## Repository layout

| Path | Responsibility | Shipped in archive |
| --- | --- | --- |
| `src/` | Package implementation (`Minspec\UXor\`), CLI (`src/Console/`), and Mate tools (`src/Mate/`) | Yes |
| `bin/uxor` | Companion CLI executable | Yes |
| `config/services.php` | Symfony AI Mate container wiring | Yes |
| `resources/uxor/` | Generated offline catalog, manifests, and kit docs from `minspec/uxor` | Yes |
| `resources/workflows/` | Package-authored composition workflows (`customer-management.md`) | Yes |
| `skills/` | Symfony AI Mate skills (`uxor-setup`, `uxor-build`, `uxor-verify`) | Yes |
| `README.md`, `OPERATIONS.md`, `INSTRUCTIONS.md`, `LICENSE`, `NOTICE`, `composer.json` | Shipped package documentation, metadata, and legal attribution | Yes |
| `tools/` | Reference generator, guide generator, archive/consumer verifier, release planner | No |
| `tests/` | PHPUnit test suite and Python unittest suite | No |
| `dev/` | Customer workflow Symfony consumer harness and Playwright E2E suite | No |
| `website/` | Static GitHub Pages documentation generator, shared theme, and SEO/AEO exports | No |
| `scripts/` | Repository policy checks (`check_attribution.py`) | No |
| `docs/` | Repository governance docs (`repository-gates.md`) | No |
| `.github/`, `.claude/`, `AGENTS.md`, `CHANGELOG.md`, `CONTRIBUTING.md`, `SECURITY.md`, `phpunit.xml.dist` | Repository workflows, policies, and test configuration | No |

## Local setup and validation

Requires PHP `>=8.4`, Composer 2, and Python 3.12+.

Both this checkout and the reusable `dev/app` fixture set `extra.symple.auto-setup` to `false`
to keep local development configuration and instructions unchanged during dependency installs.
Symple reads the root application's setting only. Consumers do not inherit this checkout's opt-out.

```sh
composer update --no-interaction --no-progress
composer validate --strict
composer run docs:check
composer test
python3 -m unittest discover -s tests -v
python3 tools/check-package.py --consumer
python3 scripts/check_attribution.py --audit --head HEAD
```

Test compatibility with lowest allowed dependency versions before release:

```sh
composer update --prefer-lowest --prefer-stable --no-interaction --no-progress
composer test
```

To run the customer workflow Symfony consumer harness and Playwright E2E suite (requires Node.js and Chromium; see [dev/README.md](dev/README.md)):

```sh
bash dev/check-workflow.sh
```

## Syncing bundled kit references and generated guides

Install the Composer dependencies first so the generator can load the package classes.
Regenerate `resources/uxor/` from a clean checkout of the published `https://github.com/minspec/uxor`
tag. For example, after UXor 0.4.2 is published, use the matching checkout for both commands.

```sh
php tools/generate-reference.php --source=/path/to/uxor --ref=0.4.2
php tools/generate-reference.php --source=/path/to/uxor --ref=0.4.2 --check
```

`ReferenceGenerator` reads only input file bytes (never Git state or commits), strips repository-only
`<!-- bundle:omit:start/end -->` sections, rewrites relative links to release-pinned URLs, and rejects
missing targets, symlinks, unversioned agent endpoints, and moving-branch links.

Regenerate the CLI reference in `OPERATIONS.md` and installation steps in `README.md` and
`website/site.json` whenever CLI options, `composer.json` requirements, plugin settings,
`tools/consumer-requirements.json`, or the Companion release version change. The website publishes
the generated command on the home page, in `catalog.json` and in `llms.txt`.

```sh
composer run docs:generate
composer run docs:check
```

### Export an application snapshot

Get the full commit ID for the published kit release from a trusted release record. In a Companion
checkout with Composer dependencies installed, point the exporter at a separate, clean checkout of
that release including its tag. Use a new file outside the kit checkout.
The example pairs UXor 0.4.1 with its release commit. For another release, change the tag,
commit and output filename together.

```sh
php tools/export-snapshot.php --source=/path/to/uxor --ref=0.4.1 \
    --commit=faf3d83516640b4ea277f3d2806b01614c9e02c4 --output=uxor-0.4.1.snapshot.json
```

The exporter checks the local tag and HEAD against the supplied commit, rejects local changes
including ignored files and packages the same reference files as the generator in one JSON file.
It runs offline and relies on you to verify the release record. Publish the printed SHA-256
through an independent trusted channel so consumers can verify the snapshot before using it.

## Archive and consumer verification

`tools/check-package.py` exports `git archive HEAD` and verifies it against an explicit allowlist and
denylist independent of `.gitattributes`:

- Rejects symlinks, hardlinks, unsafe paths, and any repository-only file or directory.
- Verifies every tracked file under `bin/`, `config/`, `resources/`, `skills/`, and `src/` is exported,
  `bin/uxor` is executable, relative links in shipped guides resolve inside the archive, and `composer.json`
  declares valid `autoload.psr-4`, `bin`, and `extra.ai-mate` entries.
- With `--consumer`, installs the exported dist tarball via Composer into a throwaway consumer project,
  exercises every `vendor/bin/uxor` command and Mate discovery/validation/tool call, and confirms
  `composer install --no-dev` omits the companion and bundled `minspec/symple` packages and binaries from
  production installs. The first consumer opts out of automatic setup and checks manual discovery.
  A fresh Symfony 8.2 Flex skeleton runs the generated commands with the default settings and checks
  that Symple 0.2.1 and later make the catalog available through Mate without manual initialization.
  For an unreleased build it replaces only Companion's version selector with `dev-candidate`. A separate
  production tree installs from the resulting lock file, warms the cache, lints services and Twig templates,
  and checks a component response (HTTP 200), absent test and profiler routes (404), and absent dev tools.

## Commit and pull request attribution

Use an accountable person's Git identity or the repository's existing neutral automation identity. Do not
attribute a commit or pull request to Claude, Codex, Grok, Anthropic, OpenAI, or xAI: omit their
author/committer identities, attribution trailers, generated-with signatures, and model session links.
This is a metadata policy, not a ban on using or discussing development tools; ordinary technical
references to those tools and providers remain allowed. Dependabot and established neutral repository
automation identities remain allowed.

Validation checks the full history reachable from a proposed head plus the pull request title and body.
A branch based on superseded history must be rebased; there is no grandfathered range for prohibited
attribution. Both 40-character SHA-1 and 64-character SHA-256 Git commit hashes are supported.

The `CI` workflow runs `scripts/check_attribution.py` unconditionally in `lint` on every pull request
(`opened`, `synchronize`, `reopened`, `edited`), on pushes to `main`, and on the weekly schedule, feeding
the required `checks` gate (see [docs/repository-gates.md](docs/repository-gates.md)). `.github/CODEOWNERS`
protects `scripts/check_attribution.py` and `.github/workflows/ci.yml`.

The shared `.claude/settings.json` suppresses default commit and pull-request footers for standard project
configuration. It is a convenience, not an enforcement boundary; the history audit remains the policy gate.

## Releases

1. Move `CHANGELOG.md` entries under `## [Unreleased]` to a new `## [X.Y.Z]` heading (without a `v` prefix).
2. Run `composer run docs:generate`, `composer run docs:check`, `composer test`,
   `python3 tools/check-package.py --consumer --target-version X.Y.Z`, and
   `tools/release-plan.sh --dry-run --expect X.Y.Z`.
3. Merge the release pull request into `main`. After `CI` passes on `main`, `.github/workflows/release.yml`
   runs a read-only consumer check for the release commit, creates the annotated `X.Y.Z` tag, publishes
   the GitHub Release with that commit's changelog notes, and calls `.github/workflows/pages.yml` to deploy
   the documentation website for that release.

Only publishing the newest release triggers Pages. Ordinary merges and publishing missing GitHub
Releases for older tags leave the site unchanged.

To rebuild the latest published stable release, run
`gh workflow run pages.yml --repo minspec/uxor-companion --ref main`. The workflow verifies that
the tagged commit belongs to the history of `main` before building the site. It checks the release
and tag again before deploying. Verify that
[release.json](https://minspec.github.io/uxor-companion/release.json) reports the release number
in both `version` and `ref`, and the tagged commit in `commit`.
