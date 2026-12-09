---
name: uxor-build
description: Use to design and implement a consuming Symfony application feature with UXor Twig components, page blocks, Forms, Stimulus and Turbo.
---

# Build an application feature with UXor

Follow the application's instructions and authorized task. Preserve its customized components and business code.

## Block-first fast path

Prefer UXor's ready-made **blocks** (`type: "block"`) before hand-assembling low-level primitives:

1. **Discover blocks and workflows:** call `uxor_catalog(type="block")` (or search by intent / Twig tag) and read the matching guide from `uxor://workflows` (`crud-resource-screens`, `app-shell-dashboard`, `auth-and-verification`, `settings-and-team`, `rich-forms`, `customer-management`).
2. **Plan one install pass:** call `uxor_plan` with the comma-separated block/recipe list (e.g. `resource-index,resource-detail,form-page,danger-zone`) to resolve transitive dependencies and get exact copy-pasteable `composer require`, `ux:install`, `importmap:require`, CSS `@import`, and `ux:icons:lock` commands.
3. **Read inline props & blocks:** call `uxor_component` for each selected block or component — it returns parsed `<twig:...>` props, slots/blocks, controllers, and dependencies inline, and `uxor://reference/<recipe>/README.md` ships with expanded offline API reference tables.
4. **Implement and verify:** wire application controllers, forms (HTTP 303 on success, HTTP 422 on validation errors), CSRF tokens (same-origin relative `path(...)` actions, POST sign-out via `path('app_logout')` rather than `logout_path()`, `data-controller="uxor-ephemeral"` instead of `data-turbo-temporary`, `<twig:CopyButton target="#..." />` rather than `value=` for secrets, and controller variables rather than `app.flashes` for inline `feedback` / one-time tokens under `layouts/*`), and templates; run `uxor_doctor(allInstalled=true)` for a single-pass wiring check across all installed recipes, then hand off to `mate-uxor-verify`.

## Procedure

1. Define the requested user journey: initial/loading/empty states, inputs, validation, successful action,
   updated content, feedback, focus and Back/Forward behavior. Select the relevant Turbo or Live transitions.
2. Search `uxor_catalog` (with `type`, `interactive`, or `capability` filters) and inspect installed or customized
   component copies in the application before editing. Use `uxor_plan` and `mate-uxor-setup` if any recipe or
   dependency is missing.
3. Inspect `uxor_component` and read `uxor://reference/<recipe>/README.md` and `uxor://reference/docs/GUIDE.md`
   for component props, slots/blocks, Stimulus cleanup, theme roles, Lucide icons, and strict CSP rules.
4. Consult `uxor://workflows` (`uxor_workflow`) for multi-screen composition patterns (CRUD screens, app shell +
   dashboard, auth + verification, settings + team/tokens/billing, rich forms, and searchable modal-editor lists).
5. Implement application-owned controllers, forms, validation, routing and templates. Keep UXor recipes owned
   and customizable by the application.
6. Run `uxor_doctor` (`allInstalled: true`) for static wiring checks, then use `mate-uxor-verify` to verify the
   served interaction. If `xormania/php-xor` is installed, use `mate-php-xor-build` for Mago/Serena source
   analysis and compiled Symfony container queries.

## References

- `uxor_catalog`, `uxor_component`, `uxor_plan`, `uxor_reference`, `uxor_workflow`, `uxor_doctor`
- `uxor://workflows`, `uxor://reference/docs/GUIDE.md`, `uxor://reference/FOR-AGENTS.md`
- Report delivered behavior, reused components, checks performed and any remaining unknowns.
