# Building with UXor in an application

Follow the consuming Symfony application's instructions, authorized task and configured runtime.
Its copied components, configuration and business code belong to that application.

Use `mate-uxor-setup` for UXor kit setup and component installation, `mate-uxor-build` to build
features with UXor components, and `mate-uxor-verify` to verify component wiring and browser behavior.
Use `uxor://reference/FOR-AGENTS.md` and the selected component's reference (`uxor://reference/<recipe>/README.md`)
when selecting or adapting recipes.
Inspect installed and customized application copies before editing; reference digests identify supplied
guidance, not application source provenance.

## Discover UXor references and wiring

- Run UXor, Composer, Symfony Console and Mate in the application's actual PHP environment.
- Select `--project-root` explicitly across applications or worktrees.
- Search `uxor_catalog` first (filter by `type=block`, `interactive`, or `capability`); `uxor://catalog` is only the
  initial page. Use `uxor_plan` to compute exact transitive `ux:install`, Composer, importmap, CSS, and icon commands
  for one or more recipes. Use `uxor_reference` and `uxor_workflow` with continuation offsets for bounded reads.
- Use `uxor_project` and `uxor_doctor` (including `allInstalled: true`) for read-only static inspection of UXor
  runtime dependencies and documented (or `extra.uxor`-configured) asset/controller/PHP wiring. Static checks never
  prove runtime behavior.
- Toolkit's `bin/console ux:install` remains the component installation path. Keep runtime UI dependencies
  in `require` and `xormania/uxor` in `require-dev`.

## Optional php-xor tooling

If `xormania/php-xor` is also installed in the application, use its Mate tools (`php_xor_*`) and
skills (`mate-php-xor-*`) for Mago/Serena source navigation, compiled Symfony wiring, headless browser
diagnostics, and Symfony profiler inspection.

## References

- Catalog, planning, and guides: `uxor_catalog`, `uxor_component`, `uxor_plan`, `uxor_reference`,
  `uxor://reference/INSTALL.md`, `uxor://reference/docs/GUIDE.md`, `uxor://reference/docs/APPLICATION-TESTING.md`
- End-to-end composition workflows: `uxor://workflows` (`crud-resource-screens`, `app-shell-dashboard`,
  `auth-and-verification`, `settings-and-team`, `rich-forms`, `customer-management`)
- Full CLI and `extra.uxor` reference: `vendor/xormania/uxor/OPERATIONS.md`
