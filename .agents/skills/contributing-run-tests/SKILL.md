---
name: contributing-run-tests
description: Use before running tests or verification checks locally in xormania/uxor-companion.
---

# Run the checks a change needs

Follow [AGENTS.md](../../../AGENTS.md) and [CONTRIBUTING.md](../../../CONTRIBUTING.md#local-setup-and-validation).

## Procedure

1. Run the core package checks for any PHP, config, doc, or tooling change:
   `composer validate --strict`, `composer run docs:check`, `composer test`, and
   `python3 -m unittest discover -s tests`.
2. For dependency or compatibility changes, also verify `--prefer-lowest --prefer-stable`.
3. For changes to `website/` or published Markdown guides, validate and test `website/` per
   [website/README.md](../../../website/README.md) (`--check-links` + website PHPUnit).
4. For changes to `dev/`, `resources/workflows/`, `resources/uxor/`, or `src/` wiring/doctor logic, run
   `bash dev/check-workflow.sh` (see [dev/README.md](../../../dev/README.md)).
5. After committing, run `python3 tools/check-package.py` (add `--consumer` for shipped payload, Composer, or
   archive changes) and `python3 scripts/check_attribution.py --audit --head HEAD`.
6. Report every check as passed, failed, or not run (with reason).
