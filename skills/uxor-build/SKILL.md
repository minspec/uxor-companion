---
name: uxor-build
description: Use to design and implement a consuming Symfony application feature with UXor Twig components, Forms, Stimulus and Turbo.
---

# Build an application feature with UXor

Follow the application's instructions and authorized task. Preserve its customized components and business code.

## Procedure

1. Define the requested user journey: initial/loading/empty states, inputs, validation, successful action,
   updated content, feedback, focus and Back/Forward behavior. Select the relevant Turbo or Live transitions.
2. Search `uxor_catalog` and inspect installed or customized component copies in the application before editing.
   Use `mate-uxor-setup` if a required UXor recipe or dependency is missing.
3. Read `uxor://reference/<recipe>/README.md` and `uxor://reference/docs/GUIDE.md` for component props,
   slots/blocks, Stimulus cleanup, theme roles, icons and strict CSP rules.
4. For searchable list + modal editor + Turbo Stream feedback flows, read `uxor://workflow/customer-management`
   (or `uxor_workflow`).
5. Implement application-owned controllers, forms, validation, routing and templates. Keep UXor recipes owned
   and customizable by the application.
6. Run `uxor_doctor` for static wiring checks, then use `mate-uxor-verify` to verify the served interaction.
   If `xormania/symfony-dev` is installed, use `mate-symfony-dev-build` for Mago/Serena source analysis and
   compiled Symfony container queries.

## References

- `uxor_catalog`, `uxor_component`, `uxor_reference`, `uxor_workflow`
- `uxor://reference/docs/GUIDE.md`, `uxor://reference/FOR-AGENTS.md`
- Report delivered behavior, reused components, checks performed and any remaining unknowns.
