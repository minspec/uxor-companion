---
name: uxor-build
description: Use to design and implement a consuming Symfony application feature end to end with UXor Twig components, page blocks, Forms, Stimulus, and Turbo.
---

# Build an application feature with UXor

Follow the application's instructions and authorized task. Preserve its customized components and business code.
If UXor prerequisites or `theme` are not yet set up in the application, run `mate-uxor-setup` first.

## Block-first fast path

Prefer UXor's ready-made **blocks** (`type: "block"`) before hand-assembling low-level primitives:

1. **Discover blocks, recipes, and workflows:** call `uxor_catalog` (`type="block"`, `interactive`, `capability`, or `query` with `data.next_offset` pagination) and read the matching guide from `uxor://workflows` via `uxor_workflow` (`crud-resource-screens`, `app-shell-dashboard`, `auth-and-verification`, `settings-and-team`, `rich-forms`, `customer-management`).
2. **Plan one install pass:** call `uxor_plan` with the comma-separated block/recipe list (for example `layouts,resource-index,resource-detail,form-page,danger-zone,data-table`) to resolve transitive dependencies and get exact `composer require`, `ux:install`, `importmap:require`, relative theme-first CSS `@import`, and `ux:icons:lock` commands. Inspect `warnings`, `kit_mismatch`, and `dependencies.composer_incompatible` before running commands.
3. **Read inline props & blocks:** call `uxor_component` for each selected block or component — it returns parsed `<twig:...>` Twig props and PHP `#[LiveProp]` inputs, slots/blocks, controllers, and dependencies inline, and `uxor://reference/<recipe>/README.md` ships with expanded offline API reference tables. Always read already-installed local copies before modifying them.
4. **Install and wire cleanly:** run the planned `composer require`, `ux:install` (only for missing recipes/deps — never overwrite customized copies), `importmap:require`, and `ux:icons:lock` commands, and add any missing CSS `@import` directives to the app stylesheet in theme-first order (`uxor.css` before dependent recipe stylesheets).
5. **Implement application code and hand off to verification:** wire Symfony controllers, forms (HTTP 303 on success, HTTP 422 on validation errors), CSRF tokens (same-origin relative `path(...)` actions, POST sign-out via `path('app_logout')` rather than `logout_path()`, `data-controller="uxor-ephemeral"` instead of `data-turbo-temporary`, `<twig:CopyButton target="#..." />` rather than `value=` for secrets, and controller variables rather than `app.flashes` for inline `feedback` / one-time tokens under `layouts/*`), and templates. Run `uxor_doctor(allInstalled: true)` (plus Mago / `mate-php-xor-build` when `xormania/php-xor` is installed), then hand off directly to `mate-uxor-verify`.

## Procedure

1. Define the requested user journey: initial/loading/empty states, inputs, validation, successful action,
   updated content, feedback, focus and Back/Forward behavior. Select the relevant Turbo or Live transitions.
2. Search `uxor_catalog` (`type`, `interactive`, `capability`, `query`) and inspect installed or customized
   component copies in the application before editing. Run `uxor_plan` (and `mate-uxor-setup` if prerequisites
   or `theme` are missing) to install missing recipes and runtime packages cleanly.
3. Inspect `uxor_component` and read `uxor://reference/<recipe>/README.md` and `uxor://reference/docs/GUIDE.md`
   for component props (including PHP `#[LiveProp]` inputs), slots/blocks, Stimulus cleanup, theme roles,
   Lucide icons, and strict CSP rules.
4. Consult `uxor://workflows` (`uxor_workflow`) for multi-screen composition patterns (CRUD screens, app shell +
   dashboard, auth + verification, settings + team/tokens/billing, rich forms, and searchable modal-editor lists).
5. Implement application-owned controllers, forms, validation, routing and templates. Keep UXor recipes owned
   and customizable by the application.
6. Run `uxor_doctor(allInstalled: true)` for static wiring checks, use `mate-php-xor-build` / Mago when
   `xormania/php-xor` is available to check PHP/Symfony wiring, and run `mate-uxor-verify` to verify the served
   interaction end to end.

## References

- `uxor_catalog`, `uxor_component`, `uxor_plan`, `uxor_reference`, `uxor_workflow`, `uxor_doctor`
- `uxor://workflows`, `uxor://reference/docs/GUIDE.md`, `uxor://reference/FOR-AGENTS.md`
- Report delivered behavior, reused components, checks performed and any remaining unknowns.
