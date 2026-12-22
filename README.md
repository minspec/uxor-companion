# UXor Composer Companion (`minspec/uxor-companion`)

`minspec/uxor-companion` is the all-in-one Symfony development starter for the [UXor Symfony UX Toolkit kit](https://github.com/minspec/uxor). Use it to find recipes, plan installations and check your Symfony application.

- **UXor offline catalog, planner & doctor:** all 89 recipes and 24 page blocks, release-pinned offline references, composition workflows, transitive `uxor plan` resolution, and static `uxor doctor` wiring checks.
- **Self-driving Symfony AI Mate tools & skills:** `mate-uxor-setup`, `mate-uxor-build`, and `mate-uxor-verify` so you can describe the screen or feature you want without manually stitching commands.
- **Full Symfony dev tooling (`minspec/symple`):** Mago static analysis, Serena MCP/LSP wiring, headless browser diagnostics, and Symfony debug/profiler/Monolog Mate extensions out of the box.

Symfony UX Toolkit copies selected recipes into your application. You own and customize the copies.
Companion is a development library with no Composer plugin hooks of its own. Symfony Flex and
Symple can configure your application during installation. Review the resulting diff.

## Install

Companion 0.2.1 requires Symfony `^8.2` and Symfony UX Toolkit `^3.9`.

Run these commands from the Symfony application root. On a fresh Symfony 8.2 skeleton, Flex registers
TwigBundle, TwigComponentBundle and MonologBundle for all environments. Install those runtime dependencies
first. Otherwise the development cache clear can fail on a missing `property_accessor`, and a clean
production installation can fail loading TwigBundle or MonologBundle. In an existing app, keep compatible
requirements in place and check `config/bundles.php` before adding Monolog.

Review the Symfony AI Mate Composer plugin and [Symple](https://github.com/minspec/symple) before
approving them. Mate 1.x is in beta. Only the four named Mate packages get beta allowances in the root
`require-dev` section, so the application keeps `minimum-stability: stable`.

### Choose automatic or manual setup before installing

Starting with Symple 0.2.1, its Composer plugin sets up development tools, initializes Mate
and discovers extensions by default. This can create `mago.toml`, `.symple/` and `mate/`, update
`composer.json` and `composer.lock`, install skills and edit `AGENTS.md` and `CLAUDE.md`.
Automatic setup does not grant persistent trust to execute project code.

**To opt out**, run this command **before** the installation below or before upgrading Symple.
Choose manual setup to preserve your own root instructions or configure a different Docker host path.

```sh
composer config --json extra.symple.auto-setup false
```

This keeps the development tools available and skips Symple's automatic setup and Mate discovery.
It leaves existing files in place. Flex can still apply its recipes. For automatic setup, leave
the setting unset and continue with the installation.

### Install the development package

<!-- package-install:start -->

Requires PHP `>=8.4`.

```sh
composer require 'symfony/twig-bundle:^8.2' 'symfony/ux-twig-component:^3.9' symfony/monolog-bundle &&
composer config 'allow-plugins.minspec/symple' true &&
composer config 'allow-plugins.symfony/ai-mate-composer-plugin' true &&
composer require --dev 'minspec/uxor-companion:^0.2.1' \
    'symfony/ai-mate:^1.0@beta' \
    'symfony/ai-mate-composer-plugin:^1.0@beta' \
    'symfony/ai-monolog-mate-extension:^1.0@beta' \
    'symfony/ai-symfony-mate-extension:^1.0@beta'
```

<!-- package-install:end -->

To disable the Symple plugin entirely, replace its approval above with
`composer config allow-plugins.minspec/symple false`. To omit Symple entirely, add
`"replace": {"minspec/symple": "*"}` to the application's `composer.json` before installation and leave
out its plugin approval and the two Mate extension packages.

### Verify a production install

Use a separate clean checkout with the resulting `composer.lock`, `symfony.lock`, Flex configuration and
application sources. Supply the application's production environment settings. Start without `vendor/`,
cache or compiled assets and keep Composer scripts enabled.

```sh
(
    set -e
    export APP_ENV=prod APP_DEBUG=0
    composer install --no-dev --no-interaction
    php bin/console cache:warmup
    php bin/console lint:container
    php bin/console lint:twig templates
)
```

Request a page that renders a Twig component and check for HTTP 200 and the expected markup.
The development packages and binaries should be absent. Plugin approvals remain in `composer.json`
until you remove them.

### Check the development tools

After automatic setup, compare these two lookups in the application's PHP environment.
Both should find the keyboard shortcut component.

```sh
vendor/bin/uxor catalog --query=kbd --format=json
vendor/bin/mate tools:call uxor_catalog --query=kbd --format=json
```

With manual setup, the direct catalog command works independently of Mate.
Preview tool configuration with `vendor/bin/symple setup`. Before initializing Mate in a project
with existing root instructions, follow [Symple's onboarding guide](https://minspec.github.io/symple/onboarding/#discover-mate-tools-without-changing-root-instructions).
On a fresh project where Mate may manage the instructions, run the following sequence before
the first Mate lookup. Review the resulting changes.

```sh
vendor/bin/mate init -n
composer dump-autoload
vendor/bin/mate discover
composer update --lock
```

## Upgrading from 0.2.0

- Symple 0.2.0 required an explicit opt-in. If you prefer the previous manual workflow,
  [opt out before updating](#choose-automatic-or-manual-setup-before-installing). An existing
  explicit `false` setting stays in effect.
- The 0.2.1 setup targets UXor 0.4.2 and Symple 0.2.1. Check the installed versions with
  `composer show minspec/uxor-companion` and `composer show minspec/symple`. The kit has its own
  release number. Read `data.kit.bundled_ref` in the inspection result to see which catalog shipped.
- Keep your application's chosen kit release and any customized recipes. After updating Companion,
  run `vendor/bin/uxor inspect --format=json`. Compare `data.kit.ref` with `data.kit.metadata_ref`
  and check `data.kit.metadata_matches` before using dependency information. A mismatch now makes
  lookups exit 2. [Review the selected kit](OPERATIONS.md#check-the-selected-kit-before-installing)
  before changing a pin.
- For scripts that read Mate catalog, component or reference results, switch to
  [`untrusted_data.status` and `untrusted_data.data`](OPERATIONS.md#reading-mate-responses).
  Direct CLI JSON still exposes `status` and `data` at the top level.
- If you worked around the old skill descriptions, compare your overrides with the updated setup
  and verification skills. Review any generated instruction changes when running Mate discovery.

## Configure (`extra.uxor`)

All project paths and defaults are configurable in your application's `composer.json` under `extra.uxor`:

```json
{
    "extra": {
        "uxor": {
            "asset-profile": "auto",
            "kit-source": "https://github.com/minspec/uxor",
            "kit-ref": "0.4.2",
            "component-paths": [
                "templates/components",
                "templates/uxor",
                "src/UXor",
                "assets/controllers",
                "assets/lib"
            ],
            "paths": {
                "importmap": "importmap.php",
                "controllers-dir": "assets/controllers",
                "controllers-json": "assets/controllers.json",
                "styles-dir": "assets/styles",
                "app-stylesheet": "assets/styles/app.css",
                "console": "bin/console"
            }
        }
    }
}
```

- `asset-profile`: `auto` (detects AssetMapper + `importmap.php`), `assetmapper`, or `custom` (keeps asset-pipeline requirements unverified instead of failing or emitting `importmap:require`).
- Pin a fork or a release with `kit-source` and `kit-ref`. Check `data.kit.metadata_matches` before using a plan.
- For an official release with separate offline references, [import a pinned snapshot](OPERATIONS.md#import-a-pinned-snapshot)
  using `snapshot-sha256`. The optional cache lives outside `vendor/` and survives package reinstalls.
- `paths`: relocate any AssetMapper or Symfony path without colliding with non-standard project layouts.
- Leave `paths.bootstrap-js` unset to detect `assets/bootstrap.js` or `assets/stimulus_bootstrap.js` with
  `auto` or `assetmapper`. If both exist, [specify the path your entrypoint imports](OPERATIONS.md#configuration-extrauxor).

## Use with Symfony UX Toolkit

1. Search the catalog (filter by `type=block`, `interactive`, or `capability`), plan installs, and inspect a recipe:
   ```sh
   vendor/bin/uxor catalog --type=block --format=json
   vendor/bin/uxor plan resource-index form-page danger-zone --format=json
   vendor/bin/uxor component resource-index --format=json
   vendor/bin/uxor reference resource-index/README.md --format=json
   ```
2. Install recipes directly into your application using your chosen kit release:
   ```sh
   php bin/console ux:install resource-index --kit=https://github.com/minspec/uxor:<version>
   ```
3. Inspect your application's UXor wiring statically (never boots application code):
   ```sh
   vendor/bin/uxor inspect --format=json
   vendor/bin/uxor doctor --all-installed --format=json
   ```
   Use `vendor/bin/uxor doctor --all-installed --static-only` in CI to fail on broken or unresolved
   wiring. The [full report](OPERATIONS.md#doctor-results) also returns exit code 2 for pending browser
   verification. [Playwright diagnostics](OPERATIONS.md#browser-diagnostics) check rendered tables,
   modal focus, error messages, toast regions and tabs in your existing tests.
4. Read any bundled composition workflow guide (`crud-resource-screens`, `app-shell-dashboard`, `auth-and-verification`, `settings-and-team`, `rich-forms`, `customer-management`):
   ```sh
   vendor/bin/uxor workflow crud-resource-screens --format=json
   ```

## Mate tools, resources, and skills

Mate uses `extra.ai-mate` to discover the package after initialization.

- **Tools:** `uxor_catalog`, `uxor_component`, `uxor_plan`, `uxor_reference`, `uxor_workflow`, `uxor_project`, `uxor_doctor`
- **Resources:** `uxor://catalog`, `uxor://workflows`, `uxor://reference/{path}`, `uxor://workflow/{name}`
- **Skills:** `uxor-setup`, `uxor-build`, `uxor-verify` (installed by Mate as `mate-uxor-*`)

See [OPERATIONS.md](OPERATIONS.md) for the full CLI reference and sync instructions. Companion source and issue tracking live in [`minspec/uxor-companion`](https://github.com/minspec/uxor-companion) (separate from the [UXor kit repository](https://github.com/minspec/uxor)).

MIT licensed.
