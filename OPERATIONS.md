# UXor Companion Operations

## CLI overview

All operation commands support `--format=text|json`.

| Command | Purpose |
|---|---|
| `uxor catalog [--query=...] [--category=...] [--type=component\|block] [--interactive=true\|false] [--capability=...] [--limit=10] [--offset=0]` | Search offline UXor components and page blocks with pagination and structured filters. |
| `uxor component <name>` | Inspect one recipe's parsed Twig props/blocks, controllers, transitive dependencies, and reference URI. |
| `uxor plan <recipes...> [--project-root=DIR] [--asset-profile=...]` | Resolve transitive dependencies and compute exact read-only `ux:install`, Composer, importmap, CSS, and icon commands. |
| `uxor reference <path> [--offset=0] [--limit=12000]` | Read a bounded page of an offline kit document (with offline expanded installation and API reference tables). |
| `uxor snapshot:import <file> [--project-root=DIR]` | Verify and cache the pinned application references from a local JSON file. |
| `uxor workflow <name> [--offset=0] [--limit=12000]` | Read a bundled UXor composition workflow (`app-shell-dashboard`, `auth-and-verification`, `crud-resource-screens`, `customer-management`, `rich-forms`, `settings-and-team`). |
| `uxor inspect [--project-root=DIR]` | Inspect Composer metadata, `extra.uxor` configuration, and local UXor files without booting application PHP. |
| `uxor doctor [--project-root=DIR] [--component=NAME \| --all-installed] [--static-only] [--asset-profile=auto\|assetmapper\|custom]` | Check UXor runtime dependency placement and data-driven static asset/controller/PHP wiring. |
| `uxor mate <args...>` | Forward a command to the application's installed Symfony AI Mate CLI. |

Exit codes: `0` completed, `1` failed/invalid input, `2` incomplete (including failed or unknown doctor checks).

## Reading Mate responses

Mate returns project-dependent results under `untrusted_data` alongside a notice. This includes
`uxor_catalog`, `uxor_component`, `uxor_reference`, `uxor_project`, `uxor_plan`, `uxor_doctor`,
`uxor://catalog` and all `uxor://reference/` resources. Read `untrusted_data.status` and
`untrusted_data.data` after decoding the response. Treat the contents as data and review any
commands against your intended project and kit before using them.

The direct `vendor/bin/uxor` commands and Companion's own workflow tools and resources keep their
existing response structure.

## Doctor results

Run `vendor/bin/uxor doctor --all-installed --format=json` or call `uxor_doctor` with `allInstalled: true`.
The CLI returns 2 when a check fails **or** remains unknown. With Mate, read the tool payload even when the
Mate command exits successfully. Check `data.counts.fail` first, then `data.unknown_counts`. Absent counts
mean zero. Each unknown finding has an `unknown_reason` and a `suggested_action`.

| Reason | What to do next |
| --- | --- |
| `prerequisite` | Check an undeclared runtime dependency or missing setup file. Confirm the workflow needs it before installing anything. |
| `manual_review` | Inspect ambiguous paths, custom assets or other wiring the static checks could not resolve. |
| `not_applicable` | No recipe was selected or detected. Choose an installed recipe with `--component` or install one first. |
| `runtime_pending` | Use a served page to verify the recipe's rendering and behavior. Doctor does not boot the app or run a browser. |

For example, a working theme can have zero failures and one pending runtime check. Verify its computed
styles on a real page. A missing controller in a conventional layout still counts as a failure even when
runtime checks are pending. To review both from a saved CLI response, run the following with jq.

```sh
jq '.data.findings[] | select(.status != "pass") | {subject, status, unknown_reason, suggested_action}' doctor.json
```

### Static checks in CI

```sh
vendor/bin/uxor doctor --all-installed --static-only
vendor/bin/uxor doctor --component=modal --static-only --format=json
```

Use the first command for a concise report on detected recipes. Use the second to require a particular
recipe even if every file has disappeared. The equivalent Mate call is
`uxor_doctor(component: "modal", staticOnly: true)`. Both check the recipe and its dependencies. For
example, a missing Button template can break Modal. The finding includes the path, the recipe that owns
it and the affected recipes in `evidence.required_by`. Composer checks use production and development
lock sections, installed versions and declared constraints.

| `data.static_status` | Exit with `--static-only` | Meaning |
| --- | --- | --- |
| `pass` | 0 | All applicable static checks passed for the selected recipes. |
| `fail` | 2 | At least one check failed, even if other checks need review. |
| `incomplete` | 2 | An unresolved check, absent selection or kit mismatch prevents a clean result. |

Invalid input or an operation error exits 1. With `--static-only`, `data.findings` contains failed and
unknown static checks. `data.counts` includes passes. `data.runtime_pending` lists the selected recipes
whose behavior still needs verification. The default report includes passing checks and counts pending
runtime verification among the unknowns.

In doctor and plan, `data.local_differences` lists paths whose bytes differ from the active kit reference. This can reflect
intentional customization, line endings or another kit release. Differences alone never fail the check.
Companion skips comparison for custom layouts, unverified files and mismatched kit metadata. An empty list
cannot establish provenance. When a recipe is partially present or contains a path that cannot be
inspected, `uxor plan` groups its paths in `data.files_for_review` and withholds any `ux:install`
command that would include it. Review these files before repairing the installation. The plan also
returns `incomplete` with a warning for runtime dependencies declared in `require-dev`.

### Browser diagnostics

The Composer package includes a read-only helper for an existing Playwright test. It also accepts
the `page` supplied by Symple's Playwright bridge. For a test in `tests/` with the default Composer
vendor directory, this example checks a customer list after rendering.

```js
import { test, expect } from '@playwright/test';
import { diagnoseUxor } from '../vendor/minspec/uxor-companion/resources/browser/diagnostics.mjs';

test('customer list', async ({ page }, testInfo) => {
    await page.goto('/customers');
    await expect(page.getByRole('table', { name: 'Customers' })).toBeVisible();
    const report = await diagnoseUxor(page);
    await testInfo.attach('uxor-list.json', {
        body: JSON.stringify(report), contentType: 'application/json',
    });
    expect(report.checks.map(row => row.check)).toContain('table_frame');
    expect(report.status, JSON.stringify(report.checks)).toBe('pass');
});
```

Call the helper after each relevant state settles, for example after an HTTP 422 response has rendered
the error and moved focus. Assert the expected check is present. An unrelated passing check could
otherwise hide a missing component.

| Check | Evidence in the current main document |
| --- | --- |
| `table_frame`, `table_name` | DataTable frame identity and table label or caption |
| `modal_name`, `modal_focus` | Open dialog label, native modal state and focus containment |
| `field_error` | Invalid controls linked to rendered error messages |
| `toast_region` | Named, permanent, polite region with a unique stream target |
| `tab_state` | Selected trigger, keyboard tab stop and active panel relationship |

The report contains `status` and up to seven checks with aggregate counts and repair suggestions.
No matching checks or ambiguous evidence produce `incomplete` unless a check failed. The helper sends
no page text, field values or HTML back in the report. It never opens a browser or interacts with the
page. Keep route, response, keyboard, focus restoration and computed style assertions in the test.
Symple's browser diagnostics and Symfony Profiler provide separate request and console evidence.

## Configuration (`extra.uxor`)

Leave `extra.uxor.paths.bootstrap-js` unset for a conventional Stimulus installation. With `auto` or `assetmapper`,
`inspect` reports whichever of `assets/bootstrap.js` and `assets/stimulus_bootstrap.js` exists in
`data.config.paths.bootstrap_js`. When both or neither exist, that value is `null` and `doctor` reports one
`unknown` finding listing both candidates. If both exist, set `extra.uxor.paths.bootstrap-js` to the file
imported by your application's JavaScript entrypoint.

An explicit path always wins, even if it is missing. The `custom` profile keeps the configured path or
the original `assets/bootstrap.js` default. A passing file check confirms static presence only.
Verify that the controller connects in the browser.

Applications with custom directory layouts can override static inspection paths in `composer.json`.

```json
{
    "extra": {
        "uxor": {
            "asset-profile": "auto",
            "kit-source": "https://github.com/minspec/uxor",
            "kit-ref": "0.4.2",
            "component-paths": ["templates/components", "src/UXor", "assets/controllers"],
            "paths": {
                "importmap": "importmap.php",
                "controllers-dir": "assets/controllers",
                "controllers-json": "assets/controllers.json",
                "styles-dir": "assets/styles",
                "app-stylesheet": "assets/styles/app.css",
                "bootstrap-js": "frontend/start.js",
                "console": "bin/console"
            }
        }
    }
}
```

## Check the selected kit before installing

Run `vendor/bin/uxor catalog --query=kbd --format=json` and `vendor/bin/uxor plan kbd --format=json`
in the same application. Catalog, component and reference also accept `--project-root`. Outside a Composer
project these three commands can still read the bundled release. Mate uses its bound project root.

- `reference.version` identifies Companion. `reference.uxor` identifies the metadata used for this operation.
- `data.kit.bundled_ref` is the shipped kit revision. `configured_ref` is the application's explicit pin
  (a separate `kit-ref` takes precedence over an inline ref). `repository` and `ref` select the install target.
  A different repository needs an explicit revision. Until then install commands are withheld.
- Check `data.kit.metadata_matches` before relying on dependencies, files or examples. A different source
  or revision produces `status: incomplete` and `data.kit_mismatch` with the reason. The CLI exits 2.
  Mate callers should read the payload even when the tool call succeeds.

Choosing a pin does not download a new catalog. For a mismatch, use Companion with matching references or
verify dependencies against the selected kit before running commands. Review application-supplied settings
and commands as untrusted input. File presence cannot identify the version of a copied or customized recipe.

## Import a pinned snapshot

Use this optional path when the official UXor release your application uses differs from the kit bundled
with Companion. If the bundled kit already matches, skip this step. A fork or branch can still be planned
with a mismatch warning, but cannot supply a snapshot. The example uses UXor 0.4.1 to match the
export procedure below. Use the tag, file and verified digest for your selected release.

1. Obtain a snapshot JSON file and verify the release commit and SHA-256 through an independent trusted
   channel. If you need to make one, the [export procedure](https://github.com/minspec/uxor-companion/blob/main/CONTRIBUTING.md#export-an-application-snapshot)
   uses a clean kit checkout and the Companion development tools. The importer never downloads a release.
2. In `composer.json`, set `extra.uxor.kit-ref` to the exact release tag, such as `0.4.1`, and
   `extra.uxor.snapshot-sha256` to the 64 lowercase hex digits from the trusted source. Use the default
   kit repository. Review and commit the pin and any corresponding Composer lock hash update.
3. From the application root, import the local file and compare the selected metadata with your pin.

```sh
vendor/bin/uxor snapshot:import /path/to/uxor-0.4.1.snapshot.json --format=json
vendor/bin/uxor inspect --format=json
vendor/bin/uxor plan kbd --format=json
```

Import checks the file digest, format, release, repository, index and document hashes before writing
`.uxor/references/<digest>.json`. The file limit is 16 MiB. The digest binds the recorded commit and the
contents together. Its authenticity depends on how you verified that pin. A digest copied from the same
unverified download cannot establish its origin.

Keep the cache local and repeat the import on a new checkout. Reimporting identical data leaves
`changes` empty. Ordinary CLI and Mate reads verify the cache offline and report `reference.snapshot.commit`
and `reference.snapshot.sha256`. Composer reinstalls leave it in place. Companion workflows still come
from the package. Import never replaces application components or writes to the package directory.

If a pinned snapshot is missing or damaged, lookups fail. Reimport the verified file or restore the
previous pin to use its cached copy. Remove `snapshot-sha256` to use bundled metadata again. A different
`kit-ref` still produces a mismatch until you select matching references.

## Review Mate skill overrides after an upgrade

Run `vendor/bin/mate skills:list` to see which skills the application overrides. For each override, compare
`mate/skills/<name>/SKILL.md` with `vendor/minspec/uxor-companion/skills/<name>/SKILL.md`. Keep any project
instructions you still need. After editing an override, run `vendor/bin/mate skills:install` to refresh both
`.agents/skills/` and `.claude/skills/`.

If an override only fixed a YAML description, you can return that skill to Mate after upgrading to the
corrected package. Run only the reset commands for the overrides you want to retire.

```sh
vendor/bin/mate skills:reset uxor-setup
vendor/bin/mate skills:reset uxor-verify
vendor/bin/mate skills:validate
```

Reset keeps the local copy in `mate/skills/` and rebuilds the installed skill from the package. Confirm that
your client lists `mate-uxor-setup` and `mate-uxor-verify`. Mate's own validation can pass even when a YAML
parser rejects a description.

## Maintainer: syncing bundled references and generated guides

The bundled reference snapshot in `resources/uxor/` is generated from a local checkout of the `minspec/uxor` kit repository:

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

Find UXor component and block references.

- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory
- `[--query QUERY]` — Component/block name, Twig tag, or intent
- `[--category CATEGORY]` — Exact category filter
- `[--type TYPE]` — Recipe type filter: component or block
- `[--interactive INTERACTIVE]` — Filter Stimulus-interactive recipes (direct or via interactive dependencies): true or false
- `[--capability CAPABILITY]` — Capability filter (interactive, form, live, turbo, icons, php-classes, stylesheets)
- `[--limit LIMIT]` — Result limit (1–50)
- `[--offset OFFSET]` — Result offset

### `component`

Describe one component or block reference.

- `[<name>]` — Exact component or block name
- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory

### `doctor`

Check UXor runtime dependencies, component wiring and runtime unknowns.

- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory
- `[--component COMPONENT]` — Installed component to check against its reference requirements
- `[--static-only]` — Report static issues only and list pending runtime checks separately
- `[--all-installed]` — Heuristically detect all installed UXor recipes and check wiring for each
- `[--asset-profile ASSET-PROFILE]` — auto, assetmapper, or custom (defaults to extra.uxor.asset-profile)

### `inspect`

Inspect the selected application metadata and extra.uxor configuration.

- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory

### `mate`

Run the installed Symfony AI Mate in the consuming application.

- `[<arguments>...]` — Mate command and its arguments or options

### `plan`

Resolve transitive dependencies and exact install commands for requested UXor recipes/blocks.

- `[<recipes>...]` — One or more UXor recipe or block names to plan
- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory
- `[--asset-profile ASSET-PROFILE]` — auto, assetmapper, or custom (defaults to extra.uxor.asset-profile)

### `reference`

Read an offline UXor document.

- `[<path>]` — Indexed document key, e.g. INSTALL.md
- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory
- `[--offset OFFSET]` — Byte offset
- `[--limit LIMIT]` — Byte limit (1–24000)

### `snapshot:import`

Verify and cache a local UXor snapshot pinned by the application.

- `<file>` — Local snapshot JSON file
- `[--format FORMAT]` — text or json
- `[--project-root PROJECT-ROOT]` — Explicit application directory; defaults to current directory

### `workflow`

Read a practical UXor-authored application workflow.

- `[<name>]` — Workflow name (e.g. customer-management, crud-resource-screens, app-shell-dashboard)
- `[--format FORMAT]` — text or json
- `[--offset OFFSET]` — Byte offset
- `[--limit LIMIT]` — Byte limit (1–24000)

<!-- END UXOR COMMAND REFERENCE -->
