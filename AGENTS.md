# Working on `xormania/uxor-companion`

Read [README.md](README.md), [OPERATIONS.md](OPERATIONS.md), [CONTRIBUTING.md](CONTRIBUTING.md), and
[docs/repository-gates.md](docs/repository-gates.md).

## Scope and boundaries

- This repository publishes the standalone Composer development package `xormania/uxor` (PHP namespace
  `Xormania\UXor\`). Its shipped payload is strictly limited to `bin/`, `config/`, `resources/`, `skills/`,
  `src/`, `composer.json`, `INSTRUCTIONS.md`, `LICENSE`, `NOTICE`, `OPERATIONS.md`, and `README.md`.
- The Symfony UX Toolkit recipes live in the separate kit repository (`https://github.com/xormania/uxor`).
  Generic Symfony developer tooling (Mago, Serena, headless browser diagnostics, debug/profiler setup) lives
  in `xormania/symfony-dev`.
- `xormania/uxor` stays strictly in `require-dev`, never boots consuming application PHP during `inspect`
  or `doctor`, and never mutates application files on `composer install`.
- `resources/uxor/` is generated from a published release checkout of `xormania/uxor` using
  `php tools/generate-reference.php --source=<kit-checkout>`. Never hand-edit generated files under
  `resources/uxor/`.
- Generated sections in `OPERATIONS.md` (`<!-- BEGIN UXOR COMMAND REFERENCE -->`) and `README.md`
  (`<!-- package-install:start -->`) are maintained by `composer run docs:generate` and checked by
  `composer run docs:check`.

## Local verification

Use feature branches (`type/short-topic`) and pull requests against `main`. Commit and pull request titles
follow `type(scope): verb and outcome` (at most 72 characters). Before opening or updating a pull request, run:

```sh
composer validate --strict
composer run docs:check
composer test
python3 -m unittest discover -s tests -v
python3 tools/check-package.py --consumer
python3 scripts/check_attribution.py --audit --head HEAD
```

For changes affecting the customer workflow consumer harness or workflow recipes, also run `bash dev/check-workflow.sh` (see [dev/README.md](dev/README.md)). For documentation website or theme changes, see [website/README.md](website/README.md).

All repository-only files, tests, scripts, docs, and tooling must be listed with `export-ignore` in
`.gitattributes` and excluded from `git archive HEAD` (verified by `tools/check-package.py`).

## Commit and pull request attribution

Use an accountable person or the repository's neutral automation identity for Git authorship. Do not add
Claude, Codex, Grok, Anthropic, OpenAI, or xAI as an author, committer, co-author, or other commit/PR
attribution. Omit generated-with footers, model session links, and equivalent signatures from these tools.
Technical prose about them and factual dependency or compatibility records remain valid. Dependabot and
established neutral repository automation identities remain valid.
