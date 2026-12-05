# Repository release gates

The active `main` ruleset
[28813281](https://github.com/xormania/uxor-companion/rules/28813281) protects
the default branch of `xormania/uxor-companion`. The source change that
introduces `checks` and `attribution-policy` cannot make those external status
contexts required by itself; an administrator must update the ruleset after each
context has produced a real run.

The stable status contexts to require alongside `CodeQL` are:

- `checks` — `CI`'s stable aggregate gate covering `lint` (PHP syntax,
  `composer validate --strict`, `composer run docs:check`, pinned `actionlint`
  and `ShellCheck`, Python unit tests, and full-history attribution audit),
  `test` (PHP 8.4 highest and `--prefer-lowest --prefer-stable`), and
  `archive-consumer` (`tools/check-package.py --consumer`).
- `attribution-policy` — the base-controlled full reachable-history and
  pull-request metadata audit.
- `CodeQL` — static security analysis for `actions`, `javascript-typescript`, and `python`.

The attribution workflow is base-controlled: it traverses author, committer,
message, and parent metadata for the exact proposed head through GitHub's
authenticated Git commits API, stopping at the fully audited local `main`
history. It supports both 40-character SHA-1 and 64-character SHA-256 commit
hashes. It never fetches
proposed Git objects into the local repository, downloads proposed trees or
blobs, or checks out or executes pull-request code, then publishes its explicit
check on that exact head. Keep these check context names stable when changing
individual job structure. Select GitHub Actions as the expected source in the
settings UI after each has produced a real run.

This public repository must also explicitly allow
`.github/workflows/attribution.yml` to use the `pull_request_target` event in
its Actions execution policy. The workflow grants only `contents: read` and
`checks: write` to report its explicit head check; only proposed commit metadata
is read through the base repository API. Do not require `attribution-policy`
until both the event policy and a real pull-request check have been verified.

GitHub Actions reports app ID `15368` (`github-actions`); the REST proposal
below binds newly added contexts to that source rather than accepting any
non-Actions status publisher. Existing contexts (such as `CodeQL`) and their
source IDs remain unchanged. This source binding identifies the GitHub Actions
app, not a specific workflow: on a user-owned repository, treat this as a strong
accidental-change guard rather than an adversarially unspoofable gate.

The check is attached to the proposed head commit, so it cannot inspect a merge
or squash commit whose message is edited in the GitHub merge dialog after the
check runs. Pull-request title and body edits also keep the same head SHA; the
`edited` trigger requests a fresh audit but cannot make that queueing interval
atomic. Review the final merge text, and rely on the scheduled daily
full-history audit to detect anything that reaches `main` despite pre-merge
controls.

An administrator can use the ruleset UI to require `checks`,
`attribution-policy`, and `CodeQL`, and decide whether branches must be up to
date. To prepare a reviewable REST update for ruleset `28813281` while
preserving all other current settings:

```sh
mkdir -p out/admin
# Fetch again at the time of review; any earlier snapshot can become stale.
gh api repos/xormania/uxor-companion/rulesets/28813281 > out/admin/main-ruleset-observed.json
# Replace PR_HEAD_SHA with the reviewed PR's exact head; verify contexts and sources.
gh api repos/xormania/uxor-companion/commits/PR_HEAD_SHA/check-runs \
  --jq '.check_runs[] | select(.name == "checks" or .name == "attribution-policy" or .name == "CodeQL") | {name, app_id: .app.id, app_slug: .app.slug, status, conclusion}'
python3 - <<'PY'
import json
from pathlib import Path
folder = Path('out/admin')
observed = json.loads((folder / 'main-ruleset-observed.json').read_text())
allowed = {'name', 'target', 'enforcement', 'conditions', 'rules', 'bypass_actors'}
proposal = {key: value for key, value in observed.items() if key in allowed}
status_rules = [rule for rule in proposal['rules'] if rule['type'] == 'required_status_checks']
if len(status_rules) != 1:
    raise SystemExit('Current ruleset structure changed; inspect it before editing')
checks = status_rules[0]['parameters']['required_status_checks']
existing = {check['context'] for check in checks}
for context in ('checks', 'attribution-policy'):
    if context not in existing:
        checks.append({'context': context, 'integration_id': 15368})
(folder / 'main-ruleset-proposed.json').write_text(json.dumps(proposal, indent=2) + '\n')
PY
diff -u out/admin/main-ruleset-observed.json out/admin/main-ruleset-proposed.json || true
```

After reviewing the generated diff, confirming `CodeQL` remains preserved, and
verifying that both `checks` and `attribution-policy` report app ID `15368` and
slug `github-actions`, an administrator can apply the update with:

```sh
gh api --method PUT repos/xormania/uxor-companion/rulesets/28813281 \
  --input out/admin/main-ruleset-proposed.json
```

The payload preserves the observed strictness, bypass actors, review controls,
merge methods, and other rules. Re-read the ruleset after applying and confirm
the expected check sources in the UI.

Official references: [ruleset REST update](https://docs.github.com/en/rest/repos/rules#update-a-repository-ruleset),
[required status checks](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches#require-status-checks-before-merging),
[ruleset workflow behavior](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/troubleshooting-rules),
and [secure `pull_request_target` use](https://docs.github.com/en/actions/reference/security/securely-using-pull_request_target).
