---
name: uxor-verify
description: "Use to close the verification loop for UXor features: static wiring checks via uxor_doctor, Mago static analysis, headless browser rendering/interaction verification, and Symfony Profiler inspection."
---

# Verify UXor components and interactions

Follow the consuming application's instructions and authorized task. Use its actual code, runtime and tests.

## Procedure

1. **Identify scope and runtime:** locate the application root (`--project-root`), PHP runtime, served URL,
   and changed UXor components or user journeys.
2. Run `uxor_doctor(allInstalled: true, staticOnly: true)` or
   `vendor/bin/uxor doctor --all-installed --static-only --format=json`. Check expected recipes by
   name with `--component` if all their files could be missing. Read `data.static_status`, then
   `data.findings` for paths, dependency constraints, affected recipes and suggested actions.
   Preserve `data.local_differences` and review `uxor_plan` results under `data.files_for_review`
   before repairs. A static pass leaves `data.runtime_pending` unverified.
3. **Run static PHP analysis (`minspec/symple` Mago) when available:** when `minspec/symple` is installed
   (bundled by default with `minspec/uxor-companion`), run Mago static analysis (`vendor/bin/symple-mago` with
   `--trust-project-code` when explicitly authorized for the checkout) and check Symfony wiring before browser
   testing so PHP/type/DI bugs are caught immediately.
4. **Verify rendered pages, interactions, and Symfony Profiler end to end:**
   - When `minspec/symple` is available, follow `mate-symple-verify`: visit the served route with
     `vendor/bin/symple-browser URL` (using `--wait-for SELECTOR` as needed), inspect the captured artifact with
     `symple_browser_diagnostics`, and read the exact request's `X-Debug-Token` through
     `symfony-profiler://profile/<token>` (checking exceptions, request status, forms, database queries, and logs).
   - In a Playwright or Symple bridge test, import `diagnoseUxor` from the installed
     `minspec/uxor-companion/resources/browser/diagnostics.mjs` module. Call `await diagnoseUxor(page)`
     after the relevant DOM change. Attach the JSON report to the test, assert the expected checks ran
     and investigate each failed or unknown result. An empty report is incomplete. Keep the separate
     Symple browser artifact for request and console evidence.
   - Exercise the complete user journey (via `symple` browser bridge / Playwright / application tests):
     - Validation states (HTTP 422, accessible errors, focus placement)
     - Submissions, Turbo Drive/Frames/Streams or Live Component updates (wait for observable final DOM state,
       never a generic `turbo:load` or arbitrary delay)
     - Keyboard navigation, focus restoration, Back/Forward history restoration (both Turbo Drive and native
       full-document `bfcache` for `uxor-ephemeral` reveals and `PasswordInput`), return visits and repeated mounting
     - Computed theme roles, Lucide icon rendering, and zero CSP violations or console/page errors
5. **Verify production `--no-dev` boundary:** for initial UXor installation or runtime dependency changes, verify
   application boot and rendering in an isolated `composer install --no-dev` checkout (confirming zero runtime
   dependence on `minspec/uxor-companion`, `minspec/symple`, or `symfony/ux-toolkit`).
6. **Report evidence:** inspect the final diff and report checks actually run, failures, skipped checks, and
   concrete remaining limits separately.

## References

- `uxor://reference/docs/APPLICATION-TESTING.md`
- `uxor://reference/docs/GUIDE.md`
- `uxor://reference/<recipe>/README.md`
- `mate-symple-verify` (`symple_browser_diagnostics`, `symfony-profiler://profile/<token>`)
