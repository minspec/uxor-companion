# Building with UXor in an application

Follow the consuming Symfony application's instructions, authorized task and configured runtime.
Its copied components, configuration and business code belong to that application.

This starter bundles both UXor's offline recipe catalog/planner/doctor (`uxor_*`) and `minspec/symple`
(`symple_*`, Mago, Serena, headless browser diagnostics, and Symfony profiler/Monolog Mate extensions, unless the
application opted out via Composer `replace`). Drive the full workflow end to end with the bundled skills:

- `mate-uxor-setup` — verify/apply Symfony prerequisites (`allow-contrib`, Twig/AssetMapper/Stimulus/Tailwind),
  initialize Mate and `symple` tooling as needed, and install `theme`.
- `mate-uxor-build` — read the relevant workflow, plan candidate blocks together and inspect their inputs
  (`uxor_component`, `uxor://reference/<recipe>/README.md`). Compare existing Symfony features before writing
  custom code. Explain what fits and what needs adapting, then install and wire the selected recipes.
- `mate-uxor-verify` — run `uxor_doctor` (`allInstalled: true`), verify static PHP/Symfony wiring with Mago
  (`symple`), and verify live rendering, interactions, and Symfony Profiler profiles in a headless browser.

Inspect installed and customized application copies before editing; reference digests identify supplied
guidance, not application source provenance.

## Discover UXor references, plan safely, and check wiring

- For Companion installation, follow the installed package's `vendor/minspec/uxor-companion/README.md`
  or the [installation guide](https://minspec.github.io/uxor-companion/install/). The documents under
  `uxor://reference/` describe the active snapshot or bundled kit release. Older kit snapshots can give outdated Composer
  commands for Companion.
- Symple 0.2.1 sets up development tools and Mate by default. If automatic setup would conflict with
  application instructions, use `composer config --json extra.symple.auto-setup false` in the application
  before installation or upgrade. Respect existing opt-outs and review generated files before using them.
- Run UXor, Composer, Symfony Console, `symple`, and Mate in the application's actual PHP environment.
- Select `--project-root` explicitly across applications or worktrees.
- Search `uxor_catalog` first (filter by `type=block`, `interactive`, or `capability`); `uxor://catalog` is only the
  initial page. Use `uxor_plan` to compute exact transitive `ux:install`, Composer, importmap, relative CSS `@import`
  (in theme-first order), and icon commands for one or more recipes. Check `warnings`, `kit_mismatch`, and
  `composer_incompatible` before executing planned commands; when every requested recipe and dependency is already
  present, `uxor_plan` emits zero `ux:install` commands so customized app files are preserved.
- Use `uxor_reference` and `uxor_workflow` with continuation offsets for bounded reads.
- Use `uxor_project` and `uxor_doctor` (including `allInstalled: true`) for read-only static inspection of UXor
  runtime dependencies and documented (or `extra.uxor`-configured) template/controller/shared-module/CSS/PHP wiring.
  For a compact report, set `staticOnly: true`. Read `data.static_status`, preserve `data.local_differences`
  and inspect `data.files_for_review` in the plan before repairs. Verify the relevant states in
  `data.runtime_pending` using the [Playwright helper](OPERATIONS.md#browser-diagnostics) and application tests.
- Toolkit's `bin/console ux:install` remains the component installation path. Keep runtime UI dependencies
  in `require` and keep `minspec/uxor-companion` (plus `symfony/ux-toolkit` and `minspec/symple`) in `require-dev`.

## Bundled symple tooling

When `minspec/symple` is active in the application, use its Mate tools (`symple_*`), skills
(`mate-symple-setup`, `mate-symple-build`, `mate-symple-verify`), `vendor/bin/symple-mago`,
`vendor/bin/symple-browser`, and `symfony-profiler://profile/<token>` resources to close the loop with
static analysis, headless browser diagnostics, and Symfony Profiler inspection (respecting its explicit
`--apply` and `--trust-project-code` boundaries).

## References

- Catalog, planning, and guides: `uxor_catalog`, `uxor_component`, `uxor_plan`, `uxor_reference`,
  `uxor://reference/FOR-AGENTS.md`, `uxor://reference/INSTALL.md`, `uxor://reference/docs/GUIDE.md`,
  `uxor://reference/docs/APPLICATION-TESTING.md`
- End-to-end composition workflows: `uxor://workflows` (`crud-resource-screens`, `app-shell-dashboard`,
  `auth-and-verification`, `settings-and-team`, `rich-forms`, `customer-management`)
- Full CLI and `extra.uxor` reference: `vendor/minspec/uxor-companion/OPERATIONS.md`
