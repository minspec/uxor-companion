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
- Search `uxor_catalog` first; `uxor://catalog` is only the initial page. Use `uxor_reference` and
  `uxor_workflow` with continuation offsets for bounded reads.
- Use `uxor_project` and `uxor_doctor` for read-only static inspection of UXor runtime dependencies and
  documented (or `extra.uxor`-configured) asset/controller wiring. Static checks never prove runtime behavior.
- Toolkit's `bin/console ux:install` remains the component installation path. Keep runtime UI dependencies
  in `require` and `xormania/uxor` in `require-dev`.

## Optional Symfony dev tooling

If `xormania/symfony-dev` is also installed in the application, use its Mate tools (`symfony_dev_*`) and
skills (`mate-symfony-dev-*`) for Mago/Serena source navigation, compiled Symfony wiring, headless browser
diagnostics, and Symfony profiler inspection.

## References

- Catalog and guides: `uxor_catalog`, `uxor_component`, `uxor_reference`, `uxor://reference/INSTALL.md`,
  `uxor://reference/docs/GUIDE.md`, `uxor://reference/docs/APPLICATION-TESTING.md`
- End-to-end composition guide: `uxor://workflow/customer-management`
- Full CLI and `extra.uxor` reference: `vendor/xormania/uxor/OPERATIONS.md`
