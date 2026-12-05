---
name: contributing-sync-kit
description: Use when updating bundled UXor references in resources/uxor/ from a published xormania/uxor kit release.
---

# Sync bundled UXor kit references

Follow [AGENTS.md](../../../AGENTS.md) and [CONTRIBUTING.md](../../../CONTRIBUTING.md).

## Procedure

1. Source only from a published `xormania/uxor` release tag (`X.Y.Z`), never an untagged branch.
2. Export or check out the tagged kit commit cleanly and run:
   `php tools/generate-reference.php --source=<kit-dir> --ref=<X.Y.Z>`.
3. Verify the generated bundle matches with `php tools/generate-reference.php --source=<kit-dir> --ref=<X.Y.Z> --check`
   and inspect `resources/uxor/index.json` (`source.ref`, `source.inputs_sha256`).
4. Run `composer run docs:generate`, `composer run docs:check`, `composer test`, `website` build/tests, and
   `python3 tools/check-package.py --consumer`.
5. Run `bash dev/check-workflow.sh` (with `UXOR_KIT_SOURCE=<kit-dir>` if offline) to confirm the pinned kit
   recipes still install and pass E2E + production runtime checks.
