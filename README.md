# UXor Composer Companion (`xormania/uxor-companion`)

`xormania/uxor-companion` is the all-in-one Symfony development starter for the [UXor Symfony UX Toolkit kit](https://github.com/xormania/uxor). One `composer require --dev` gives you and your coding agent:

- **UXor offline catalog, planner & doctor:** all 89 recipes and 24 page blocks, release-pinned offline references, composition workflows, transitive `uxor plan` resolution, and static `uxor doctor` wiring checks.
- **Self-driving Symfony AI Mate tools & skills:** `mate-uxor-setup`, `mate-uxor-build`, and `mate-uxor-verify` so you can describe the screen or feature you want without manually stitching commands.
- **Full Symfony dev tooling (`xormania/php-xor`):** Mago static analysis, Serena MCP/LSP wiring, headless browser diagnostics, and Symfony debug/profiler/Monolog Mate extensions out of the box.

Symfony UX Toolkit copies selected recipes into your application, where you own and customize them. This package (`type: library`) stays strictly in `require-dev`, installs no Composer plugin hooks of its own, and does **not** mutate application files on `composer install` (`xormania/php-xor` also keeps `extra.php-xor.auto-setup: false` by default). `composer install --no-dev` omits all development packages and binaries from production installs, while `config.allow-plugins` and stability settings remain in `composer.json` (and can be removed if you drop the package).

## Install

This release integrates with Symfony AI Mate 1.x while 1.x is in beta: `xormania/uxor-companion` requires `symfony/ai-mate` and `symfony/ai-mate-composer-plugin` at `^1.0.0-BETA1`, and bundled `xormania/php-xor` also requires `symfony/ai-monolog-mate-extension` and `symfony/ai-symfony-mate-extension` at `^1.0.0-BETA1`. Because Composer only applies stability flags from the root `composer.json`, `minimum-stability: beta` paired with `prefer-stable: true` keeps stable releases everywhere else without pinning those four transitive packages directly, and allowing the dev plugins (`symfony/ai-mate-composer-plugin` and `xormania/php-xor`) enables automatic Mate tool/skill discovery and `php-xor` tooling.

<!-- package-install:start -->

Requires PHP `>=8.4`.

For a fresh application or a noninteractive install, apply these project settings first.

```sh
composer config minimum-stability 'beta'
composer config prefer-stable true
composer config 'allow-plugins.symfony/ai-mate-composer-plugin' true
composer config 'allow-plugins.xormania/php-xor' true
```

Install the development package.

```sh
composer require --dev 'xormania/uxor-companion:^0.1.3'
```

<!-- package-install:end -->

- **Zero install-time mutation:** `xormania/php-xor` keeps `extra.php-xor.auto-setup: false` by default, so `composer require --dev` never edits your application files.
- **Production `--no-dev` boundary:** `composer install --no-dev` omits `xormania/uxor-companion`, `xormania/php-xor`, Symfony AI Mate, Mago, and Symfony UX Toolkit packages and binaries from production installs; `config.allow-plugins` and stability settings remain in `composer.json` (and can be removed if you drop the package).
- **Keeping `minimum-stability: stable`:** if you prefer not to set project-wide `minimum-stability: beta`, require all four beta Mate packages explicitly in `require-dev` (`symfony/ai-mate:^1.0@beta`, `symfony/ai-mate-composer-plugin:^1.0@beta`, `symfony/ai-monolog-mate-extension:^1.0@beta`, `symfony/ai-symfony-mate-extension:^1.0@beta`) alongside `xormania/uxor-companion` — or only `symfony/ai-mate:^1.0@beta` and `symfony/ai-mate-composer-plugin:^1.0@beta` when opting out of `xormania/php-xor`.
- **Minimalist opt-out:** if you only want the UXor catalog, planner, doctor, and UXor Mate tools without `xormania/php-xor`, add `"replace": {"xormania/php-xor": "*"}` to your application's `composer.json` (or deny `"xormania/php-xor": false` in `config.allow-plugins` to keep its plugin inactive).

Once installed, tell your coding agent what screen or feature to build — its bundled Mate skills (`mate-uxor-setup`, `mate-uxor-build`, `mate-uxor-verify`) handle Symfony prerequisites, recipe planning, installation, wiring, static analysis, and browser/profiler verification. Or verify the bundled catalog directly:

```sh
vendor/bin/uxor catalog --query=kbd --format=json
vendor/bin/mate tools:call uxor_catalog --query=kbd --format=json
```

## Configure (`extra.uxor`)

All project paths and defaults are configurable in your application's `composer.json` under `extra.uxor`:

```json
{
    "extra": {
        "uxor": {
            "asset-profile": "auto",
            "kit-source": "https://github.com/xormania/uxor",
            "kit-ref": "0.4.0",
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
                "bootstrap-js": "assets/bootstrap.js",
                "console": "bin/console"
            }
        }
    }
}
```

- `asset-profile`: `auto` (detects AssetMapper + `importmap.php`), `assetmapper`, or `custom` (keeps asset-pipeline requirements unverified instead of failing or emitting `importmap:require`).
- `kit-source` / `kit-ref`: pin a custom fork or specific kit release tag; `uxor plan` preserves your configured source/ref and warns whenever it differs from the bundled offline reference.
- `paths`: relocate any AssetMapper or Symfony path without colliding with non-standard project layouts.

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
   php bin/console ux:install resource-index --kit=https://github.com/xormania/uxor:<version>
   ```
3. Inspect your application's UXor wiring statically (never boots application code):
   ```sh
   vendor/bin/uxor inspect --format=json
   vendor/bin/uxor doctor --all-installed --format=json
   ```
4. Read any bundled composition workflow guide (`crud-resource-screens`, `app-shell-dashboard`, `auth-and-verification`, `settings-and-team`, `rich-forms`, `customer-management`):
   ```sh
   vendor/bin/uxor workflow crud-resource-screens --format=json
   ```

## Mate tools, resources, and skills

Mate discovers this package automatically via `extra.ai-mate`:

- **Tools:** `uxor_catalog`, `uxor_component`, `uxor_plan`, `uxor_reference`, `uxor_workflow`, `uxor_project`, `uxor_doctor`
- **Resources:** `uxor://catalog`, `uxor://workflows`, `uxor://reference/{path}`, `uxor://workflow/{name}`
- **Skills:** `uxor-setup`, `uxor-build`, `uxor-verify` (installed by Mate as `mate-uxor-*`)

See [OPERATIONS.md](OPERATIONS.md) for the full CLI reference and sync instructions. Companion source and issue tracking live in [`xormania/uxor-companion`](https://github.com/xormania/uxor-companion) (separate from the [UXor kit repository](https://github.com/xormania/uxor)).

MIT licensed.
