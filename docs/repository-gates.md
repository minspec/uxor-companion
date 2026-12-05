# Repository release gates

The active `main` ruleset
[28813281](https://github.com/xormania/uxor-companion/rules/28813281) protects
the default branch of `xormania/uxor-companion`.

The stable status contexts required on `main` are:

- `checks` (GitHub Actions, app ID `15368`) — `CI`'s stable aggregate gate covering `lint`
  (PHP syntax, `composer validate --strict`, `composer run docs:check`, pinned `actionlint`
  and `ShellCheck`, Python unit tests, and full-history + pull-request attribution audit),
  `test` (PHP 8.4 highest and `--prefer-lowest --prefer-stable`), `website` (static docs build
  and tests), and conditional `archive-consumer` (`tools/check-package.py --consumer`).
- `CodeQL` — static security analysis for `actions`, `javascript-typescript`, and `python`.

Keep the `checks` context name stable when changing individual job structure. Do not require
path-filtered workflows (such as `Customer Workflow`) directly in the ruleset, since pull
requests outside their path filters skip them.

Because `CI` checks the proposed pull request metadata and reachable commit history before
merge, review any merge or squash commit message edited in the GitHub merge dialog; the
weekly scheduled `CI` run on `main` also audits reachable default-branch history.

An administrator can configure ruleset `28813281` in the GitHub UI or inspect it via the
REST API:

```sh
gh api repos/xormania/uxor-companion/rulesets/28813281
```

Official references:
- [Update a repository ruleset (REST)](https://docs.github.com/en/rest/repos/rules#update-a-repository-ruleset)
- [Required status checks](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches#require-status-checks-before-merging)
- [Troubleshooting rulesets](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/troubleshooting-rules)
