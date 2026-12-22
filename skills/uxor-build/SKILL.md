---
name: uxor-build
description: Use when building a Symfony feature with UXor to choose reusable blocks and framework features, wire components and verify the user journey.
---

# Build an application feature with UXor

Follow the application's instructions and authorized task. Preserve its customized components and business code.
If UXor prerequisites or `theme` are missing, run `mate-uxor-setup` first.

## Before writing custom code

1. Describe the user journey and the states that matter, including empty results, invalid input, success,
   feedback, focus and Back/Forward behavior. Check how the application handles similar screens.
2. Read the matching guide from `uxor://workflows` with `uxor_workflow`. Search `uxor_catalog` for blocks
   (`type="block"`, `query`, `interactive` or `capability`, following `data.next_offset` as needed).
   Run the read-only `uxor_plan` on the candidates together, for example
   `signup,login,form-theme,empty-state` for first-run setup and a dashboard.
3. Inspect the inputs with `uxor_component`, `uxor://reference/<recipe>/README.md` and any installed templates.
   Check required props, slots, PHP `#[LiveProp]` inputs and controllers before composing smaller components.
   For example, `LoginForm` can accept a username even though the sample uses email. See
   `uxor://workflow/auth-and-verification` for the form and firewall details.
4. Compare the application's existing code and installed Symfony packages with the feature requirements.
   Check for a matching form type, constraint, authenticator or service. If MakerBundle can fill a gap,
   inspect representative generated code in a disposable copy. Review generated fields and configuration
   changes before adopting them. Keep existing implementations that fit.
5. Briefly state what you will reuse, what needs adapting and which rules the application owns.
   For a small change, one sentence about the relevant component or service is enough.

## Implement and verify

1. Run `uxor_plan` again if the selection changed. Review `warnings`, `kit_mismatch` and
   `dependencies.composer_incompatible`. Run the planned `composer require`, `ux:install`,
   `importmap:require` and `ux:icons:lock` commands for missing dependencies and recipes.
   Never overwrite customized copies. Import `uxor.css` before dependent recipe stylesheets using the
   relative paths from the plan.
2. Wire controllers, forms, validation, routing and templates. Verify HTTP 422 for invalid forms,
   303 for a redirect after success and 200 for a successful Turbo Stream response. Follow `uxor://reference/docs/GUIDE.md` for Turbo and Live transitions,
   Stimulus cleanup, theme roles, Lucide icons and strict CSP.
3. Use same-origin relative `path(...)` actions for forms with CSRF tokens and POST to `path('app_logout')`
   for sign-out. For one-time secrets use `data-controller="uxor-ephemeral"` and
   `<twig:CopyButton target="#..." />`. Pass inline `feedback` and one-time tokens as controller variables
   because `layouts/*` consumes `app.flashes`.
4. Run `uxor_doctor(allInstalled: true, staticOnly: true)` for static wiring checks. Use `mate-symple-build` and Mago when
   `minspec/symple` is available, then `mate-uxor-verify` for the served interaction. Report delivered
   behavior, checks performed and any remaining unknowns.
