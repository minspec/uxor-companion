---
name: uxor-verify
description: Use to close the verification loop for UXor features: static wiring checks via uxor_doctor, Mago static analysis, headless browser rendering/interaction verification, and Symfony Profiler inspection.
---

# Verify UXor components and interactions

Follow the consuming application's instructions and authorized task. Use its actual code, runtime and tests.

## Procedure

1. **Identify scope and runtime:** locate the application root (`--project-root`), PHP runtime, served URL,
   and changed UXor components or user journeys.
2. **Run static UXor wiring checks (`uxor_doctor`):** call `uxor_doctor` with `allInstalled: true` (or
   `--component=<name>`) to catch misplaced `require-dev` runtime dependencies, missing Twig templates, missing
   shared `assets/lib/` modules (such as `uxor-dialog.js` or `uxor-turbo.js`), missing controllers/stylesheets/PHP
   classes, and verified leftover pre-0.3.8 UXor controllers (never delete unrelated app-owned controllers).
3. **Run static PHP analysis (`xormania/php-xor` Mago) when available:** when `xormania/php-xor` is installed
   (bundled by default with `xormania/uxor-companion`), run Mago static analysis (`vendor/bin/php-xor-mago` with
   `--trust-project-code` when explicitly authorized for the checkout) and check Symfony wiring before browser
   testing so PHP/type/DI bugs are caught immediately.
4. **Verify rendered pages, interactions, and Symfony Profiler end to end:**
   - When `xormania/php-xor` is available, follow `mate-php-xor-verify`: visit the served route with
     `vendor/bin/php-xor-browser URL` (using `--wait-for SELECTOR` as needed), inspect the captured artifact with
     `php_xor_browser_diagnostics`, and read the exact request's `X-Debug-Token` through
     `symfony-profiler://profile/<token>` (checking exceptions, request status, forms, database queries, and logs).
   - Exercise the complete user journey (via `php-xor` browser bridge / Playwright / application tests):
     - Validation states (HTTP 422, accessible errors, focus placement)
     - Submissions, Turbo Drive/Frames/Streams or Live Component updates (wait for observable final DOM state,
       never a generic `turbo:load` or arbitrary delay)
     - Keyboard navigation, focus restoration, Back/Forward history restoration (both Turbo Drive and native
       full-document `bfcache` for `uxor-ephemeral` reveals and `PasswordInput`), return visits and repeated mounting
     - Computed theme roles, Lucide icon rendering, and zero CSP violations or console/page errors
5. **Verify production `--no-dev` boundary:** for initial UXor installation or runtime dependency changes, verify
   application boot and rendering in an isolated `composer install --no-dev` checkout (confirming zero runtime
   dependence on `xormania/uxor-companion`, `xormania/php-xor`, or `symfony/ux-toolkit`).
6. **Report evidence:** inspect the final diff and report checks actually run, failures, skipped checks, and
   concrete remaining limits separately.

## References

- `uxor://reference/docs/APPLICATION-TESTING.md`
- `uxor://reference/docs/GUIDE.md`
- `uxor://reference/<recipe>/README.md`
- `mate-php-xor-verify` (`php_xor_browser_diagnostics`, `symfony-profiler://profile/<token>`)
