# Customer workflow harness

`dev/` is a repository-only verification harness for `minspec/uxor-companion`, exercised through an
independent Symfony consumer in `dev/app/`. It is excluded from exported Composer archives (`.gitattributes`) and
enforced by `tools/check-package.py`.

## Layout

| Path | Purpose |
|---|---|
| `dev/app/` | Independent Symfony application installing `minspec/uxor-companion` from `../..` in `require-dev` as `dev-main`. |
| `dev/workflow-recipes.json` | UXor recipes installed into `dev/app/` (`theme`, `data-table`, `modal`, `toast`, `form-theme`). |
| `dev/install-uxor.py` | Exports the pinned `minspec/uxor` kit ref from `resources/uxor/index.json` (or `--kit-source` / `UXOR_KIT_SOURCE`), installs recipes through Symfony UX Toolkit without `--force`, builds assets, and writes `dev/app/var/workflow-uxor.json`. |
| `dev/e2e/customer-workflow.spec.mjs` | Playwright browser suite verifying strict CSP (`'strict-dynamic'`), Turbo Frame/Stream search, sort, pagination, Back/Forward history, HTTP 422 modal validation, focus restoration, and non-JS form fallback. |
| `dev/e2e/diagnostics.spec.mjs` | Exercises the shipped Playwright helper against the customer list, invalid form and deliberately broken markup. |
| `dev/check-workflow.sh` | Runs the complete end-to-end check: Composer install, recipe install, `vendor/bin/uxor inspect` and `doctor` static wiring checks, Playwright suite, `composer install --no-dev`, and production runtime verification. |
| `dev/check-workflow-runtime.php` | Boots `App\Kernel('prod', false)` after `composer install --no-dev` and proves `/customers` renders with neither `minspec/uxor-companion`, `minspec/symple`, nor `symfony/ux-toolkit` installed. |

The reusable application opts out of Symple's automatic setup via `extra.symple.auto-setup: false`
so repeated checks leave its tooling configuration and root instructions alone. The fresh Flex
application in `python3 tools/check-package.py --consumer` exercises the default instead.

## Running locally

Requirements: PHP 8.4+ (`ctype`, `iconv`, `intl`, `mbstring`, `pdo_sqlite`, `zip`), Composer 2, Python 3, Git, and
Node.js (CI uses Node 26).

```sh
(cd dev && npm ci && npx playwright install chromium)
bash dev/check-workflow.sh
```

To test against a local checkout of `minspec/uxor` without cloning from GitHub, set `UXOR_KIT_SOURCE`:

```sh
UXOR_KIT_SOURCE=/path/to/uxor bash dev/check-workflow.sh
```

To use an already-installed Chromium binary, set `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH` to its absolute path.

## Production runtime check

`dev/check-workflow.sh` finishes by removing dev dependencies from `dev/app/` and booting the production kernel:

```sh
composer install --working-dir=dev/app --no-dev --prefer-dist --no-interaction --no-progress
php dev/app/bin/console cache:clear --env=prod --no-debug --no-interaction
php dev/check-workflow-runtime.php
```
