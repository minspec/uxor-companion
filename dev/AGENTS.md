# Customer workflow harness (`dev/`)

`dev/app/` is an independent Symfony application that consumes `xormania/uxor-companion` from the repository root,
installs the pinned UXor kit recipes from `resources/uxor/index.json`, and verifies static wiring, Playwright
E2E behavior under strict CSP, and `--no-dev` production rendering.

- Follow [dev/README.md](README.md) for prerequisites, `UXOR_KIT_SOURCE`, and running `bash dev/check-workflow.sh`.
- On shared machines, avoid colliding ports and stop only servers you started.
- Never commit `dev/node_modules/`, `dev/app/vendor/`, `dev/app/var/`, installed recipe assets/templates, or
  Playwright output.
