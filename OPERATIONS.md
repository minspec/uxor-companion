# UXor Companion Operations

## CLI overview

All operation commands support `--format=text|json`.

| Command | Purpose |
|---|---|
| `uxor catalog [--query=...] [--category=...] [--limit=10] [--offset=0]` | Search bundled UXor recipes with pagination. |
| `uxor component <name>` | Inspect one recipe's manifest, dependencies, and reference URI. |
| `uxor reference <path> [--offset=0] [--limit=12000]` | Read a bounded page of a bundled kit document (e.g. `INSTALL.md`, `modal/README.md`). |
| `uxor workflow <name> [--offset=0] [--limit=12000]` | Read a bundled UXor composition workflow (`customer-management`). |
| `uxor inspect [--project-root=DIR]` | Inspect Composer metadata, `extra.uxor` configuration, and local UXor files without booting application PHP. |
| `uxor doctor [--project-root=DIR] [--component=NAME] [--asset-profile=auto\|assetmapper\|custom]` | Check UXor runtime dependency placement and static asset/controller wiring. |
| `uxor mate <args...>` | Forward a command to the application's installed Symfony AI Mate CLI. |

Exit codes: `0` completed, `1` failed/invalid input, `2` incomplete (`doctor` found failures or runtime unknowns).

## Configuration (`extra.uxor`)

Applications with custom asset pipelines or directory layouts can override every static inspection path in `composer.json`:

```json
{
    "extra": {
        "uxor": {
            "asset-profile": "auto",
            "kit-source": "https://github.com/xormania/uxor",
            "component-paths": ["templates/components", "src/UXor", "assets/controllers"],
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

## Maintainer: syncing bundled references and generated guides

The bundled reference snapshot in `resources/uxor/` is generated from a local checkout of the `xormania/uxor` kit repository:

```sh
php tools/generate-reference.php --source=/path/to/uxor
php tools/generate-reference.php --source=/path/to/uxor --check
```

Regenerate or check the CLI command reference below and the install block in [README.md](README.md):

```sh
composer run docs:generate
composer run docs:check
```

Validate the exported Composer archive and real consumer install (ensuring repository-only files, `dev/`, `website/`, `tests/`, `tools/`, `scripts/`, and `docs/` are excluded from dist archives):

```sh
python3 tools/check-package.py
python3 tools/check-package.py --consumer
```

## CLI command reference

Run `vendor/bin/uxor <command> --help` for the installed version. Square brackets indicate inputs the Console parser accepts as optional.
To complete a lookup, give `component` or `workflow` a name, or give `reference` a document path.

<!-- BEGIN UXOR COMMAND REFERENCE -->

### `catalog`

Find UXor component references.

- `[--format FORMAT]` — text or json
- `[--query QUERY]` — Component name or intent
- `[--category CATEGORY]` — Exact category filter
- `[--limit LIMIT]` — Result limit (1–50)
- `[--offset OFFSET]` — Result offset

### `component`

Describe one component reference.

- `[<name>]` — Exact component name
- `[--format FORMAT]` — text or json

### `doctor`

Check UXor runtime dependencies, selected component wiring and runtime unknowns.

- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory
- `[--component COMPONENT]` — Installed component to check against its reference requirements
- `[--asset-profile ASSET-PROFILE]` — auto, assetmapper, or custom (defaults to extra.uxor.asset-profile)

### `inspect`

Inspect the selected application metadata and extra.uxor configuration.

- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory

### `mate`

Run the installed Symfony AI Mate in the consuming application.

- `[<arguments>...]` — Mate command and its arguments or options

### `reference`

Read a packaged UXor document.

- `[<path>]` — Indexed document key, e.g. INSTALL.md
- `[--format FORMAT]` — text or json
- `[--offset OFFSET]` — Byte offset
- `[--limit LIMIT]` — Byte limit (1–24000)

### `workflow`

Read a practical UXor-authored application workflow.

- `[<name>]` — Known workflow name: customer-management
- `[--format FORMAT]` — text or json
- `[--offset OFFSET]` — Byte offset
- `[--limit LIMIT]` — Byte limit (1–24000)

<!-- END UXOR COMMAND REFERENCE -->
