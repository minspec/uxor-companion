---
name: uxor-verify
description: Use to verify UXor component wiring, styling, accessibility, and interactive Turbo/Live/Stimulus behavior in a consuming Symfony application.
---

# Verify UXor components and interactions

Follow the consuming application's instructions and authorized task. Use its actual code, runtime and tests.

## Procedure

1. Identify the application root, PHP runtime, served URL and changed UXor components or user journeys.
2. Run `uxor_doctor` (with `allInstalled: true` or `--component=<name>`) to catch misplaced `require-dev` runtime
   dependencies, leftover pre-0.3.8 controllers, or missing static AssetMapper/CSS/controller/PHP wiring.
3. Verify the rendered page and full interaction journey against the running application:
   - Validation states (HTTP 422, accessible errors, focus placement)
   - Submissions, Turbo Drive/Frames/Streams or Live Component updates (wait for observable final DOM state,
     never a generic `turbo:load` or arbitrary delay)
   - Keyboard navigation, focus restoration, Back/Forward history restoration (both Turbo Drive and native full-document `bfcache` for `uxor-ephemeral` reveals and `PasswordInput`), return visits and repeated mounting
   - Computed theme roles, icon rendering and zero CSP violations or console/page errors
4. For initial UXor installation or runtime dependency changes, verify application boot and rendering in an
   isolated `--no-dev` install.
5. If `xormania/php-xor` is installed, use `mate-php-xor-verify` for headless browser captures,
   Symfony profiler token inspection and Mago/Serena regression tracing.
6. Inspect the final diff and report checks run, failures, skipped checks and concrete limits separately.

## References

- `uxor://reference/docs/APPLICATION-TESTING.md`
- `uxor://reference/docs/GUIDE.md`
- `uxor://reference/<recipe>/README.md`
