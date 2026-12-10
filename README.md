# UXor Composer Companion (`xormania/uxor`)

`xormania/uxor` is the Composer development companion for the [UXor Symfony UX Toolkit kit](https://github.com/xormania/uxor). It bundles the kit's recipe catalog, offline references, composition workflows, static component wiring checks, and Symfony AI Mate tools and skills.

Symfony UX Toolkit copies selected recipes into your application, where you own and customize them. This package stays strictly in `require-dev` and does **not** mutate application files on `composer install`.

For general Symfony development tooling (Mago static analysis, Serena MCP/LSP, headless browser diagnostics, and Symfony debug/profiler setup), install the separate [`xormania/php-xor`](https://github.com/xormania/php-xor) package alongside this companion.

## Install

This release integrates with Symfony AI Mate 1.x while 1.x is in beta. `prefer-stable` keeps stable packages wherever constraints allow them, and allowing Mate's Composer plugin enables automatic tool and skill discovery.

<!-- package-install:start -->

Requires PHP `>=8.4`.

For a fresh application or a noninteractive install, apply these project settings first.

```sh
composer config minimum-stability 'beta'
composer config prefer-stable true
composer config 'allow-plugins.symfony/ai-mate-composer-plugin' true
```

Install the development package.

```sh
composer require --dev 'xormania/uxor:^0.1.1'
```

<!-- package-install:end -->

Verify the bundled catalog immediately:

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

- `asset-profile`: `auto` (detects AssetMapper + `importmap.php`), `assetmapper`, or `custom` (marks layout-specific static checks as unknown instead of failing).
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
