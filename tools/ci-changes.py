#!/usr/bin/env python3
"""Fail-closed path-aware CI lane classifier for xormania/uxor-companion.

Always selects `lint` and `test`. Selects `archive_consumer=false` only for
`pull_request` events whose diff against a verified ancestor base commit is
non-empty and touches exclusively allowlisted repository-documentation files.
Any other event, path outside the allowlist, missing or invalid commit, empty
diff, or Git error fails closed and runs all lanes.
"""

from __future__ import annotations

import argparse
from collections.abc import Sequence
from dataclasses import dataclass
import json
import os
from pathlib import Path
import re
import subprocess
import sys


COMMIT_SHA = re.compile(r"^(?:[0-9a-fA-F]{40}|[0-9a-fA-F]{64})$")
SAFE_EVENT_NAME = re.compile(r"^[a-z][a-z0-9_]*$")
SAFE_OUTPUT_KEY = re.compile(r"^[a-z][a-z0-9_]*$")

# Explicit fail-closed allowlist of repository-only documentation and governance
# files that cannot affect the exported Composer archive or consumer check.
REPO_DOCS_ONLY_PATHS = frozenset(
    {
        "AGENTS.md",
        "CONTRIBUTING.md",
        "SECURITY.md",
        "CHANGELOG.md",
        "docs/repository-gates.md",
        ".github/pull_request_template.md",
        ".github/CODEOWNERS",
    }
)


class ClassificationError(RuntimeError):
    """A Git or input error that prevents safe path-based skipping."""

    def __init__(self, message: str, *, safe_reason: str) -> None:
        super().__init__(message)
        self.safe_reason = safe_reason


@dataclass(frozen=True)
class Classification:
    lint: bool
    test: bool
    archive_consumer: bool
    reason: str

    def outputs(self) -> dict[str, str]:
        return {
            "lint": "true" if self.lint else "false",
            "test": "true" if self.test else "false",
            "archive_consumer": "true" if self.archive_consumer else "false",
            "reason": self.reason,
        }


def classify_paths(event_name: str, changed_paths: Sequence[str] | None) -> Classification:
    """Classify CI lanes from an event name and changed repository-relative paths."""
    if event_name != "pull_request":
        label = event_name if isinstance(event_name, str) and SAFE_EVENT_NAME.fullmatch(event_name) else "unknown"
        return Classification(
            lint=True,
            test=True,
            archive_consumer=True,
            reason=f"full run for {label} event",
        )

    if changed_paths is None:
        return Classification(
            lint=True,
            test=True,
            archive_consumer=True,
            reason="fail-closed: changed files unavailable",
        )

    paths = list(changed_paths)
    if not paths:
        return Classification(
            lint=True,
            test=True,
            archive_consumer=True,
            reason="fail-closed: empty diff",
        )

    if all(isinstance(path, str) and path in REPO_DOCS_ONLY_PATHS for path in paths):
        return Classification(
            lint=True,
            test=True,
            archive_consumer=False,
            reason="repo-docs-only pull request",
        )

    return Classification(
        lint=True,
        test=True,
        archive_consumer=True,
        reason="changes outside repo-docs-only allowlist",
    )


def _run_git(repository: Path, arguments: Sequence[str]) -> subprocess.CompletedProcess[bytes]:
    return subprocess.run(
        ["git", "-C", str(repository), *arguments],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        check=False,
    )


def _resolve_commit(repository: Path, revision: str, *, label: str) -> str:
    result = _run_git(
        repository,
        ["rev-parse", "--verify", "--quiet", "--end-of-options", f"{revision}^{{commit}}"],
    )
    if result.returncode != 0:
        raise ClassificationError(
            f"{label} revision is not a known commit: {revision!r}",
            safe_reason=f"unknown {label} commit",
        )
    resolved = result.stdout.decode("ascii", errors="strict").strip()
    if not COMMIT_SHA.fullmatch(resolved):
        raise ClassificationError(
            f"{label} resolved to unexpected object ID: {resolved!r}",
            safe_reason=f"invalid {label} commit",
        )
    return resolved


def changed_files_between(repository: Path, base: str, head: str = "HEAD") -> list[str]:
    """Return changed paths between a verified ancestor base SHA and head."""
    if not isinstance(base, str) or not COMMIT_SHA.fullmatch(base):
        raise ClassificationError(
            f"base must be a 40-character SHA-1 or 64-character SHA-256 commit SHA: {base!r}",
            safe_reason="invalid base commit SHA",
        )
    if not isinstance(head, str) or (head != "HEAD" and not COMMIT_SHA.fullmatch(head)):
        raise ClassificationError(
            f"head must be HEAD or a full commit SHA: {head!r}",
            safe_reason="invalid head commit reference",
        )

    base_sha = _resolve_commit(repository, base, label="base")
    head_sha = _resolve_commit(repository, head, label="head")

    ancestor = _run_git(repository, ["merge-base", "--is-ancestor", base_sha, head_sha])
    if ancestor.returncode != 0:
        raise ClassificationError(
            f"base commit {base_sha} is not an ancestor of {head_sha}",
            safe_reason="base commit is not an ancestor of head",
        )

    diff = _run_git(repository, ["diff", "--name-only", "--no-renames", "-z", base_sha, head_sha, "--"])
    if diff.returncode != 0:
        detail = diff.stderr.decode("utf-8", errors="replace").strip()
        raise ClassificationError(
            f"git diff failed ({diff.returncode}): {detail}",
            safe_reason="git diff failed",
        )

    if not diff.stdout:
        return []
    return [os.fsdecode(entry) for entry in diff.stdout.split(b"\0") if entry]


def classify_repository(
    repository: Path,
    event_name: str,
    base: str | None = None,
    head: str = "HEAD",
) -> tuple[Classification, list[str]]:
    """Classify lanes for a Git checkout, failing closed on any error."""
    if event_name != "pull_request":
        return classify_paths(event_name, None), []

    if not base:
        return (
            Classification(
                lint=True,
                test=True,
                archive_consumer=True,
                reason="fail-closed: missing base commit SHA",
            ),
            [],
        )

    try:
        changed = changed_files_between(repository, base, head)
    except (ClassificationError, OSError, UnicodeError) as error:
        safe = error.safe_reason if isinstance(error, ClassificationError) else "git invocation failed"
        print(f"ci-changes: fail-closed ({error})", file=sys.stderr)
        return (
            Classification(
                lint=True,
                test=True,
                archive_consumer=True,
                reason=f"fail-closed: {safe}",
            ),
            [],
        )

    return classify_paths(event_name, changed), changed


def write_github_output(path: Path, outputs: dict[str, str]) -> None:
    """Append validated single-line key=value entries to a GitHub Actions output file."""
    lines: list[str] = []
    for key, value in outputs.items():
        if not SAFE_OUTPUT_KEY.fullmatch(key):
            raise ValueError(f"Invalid GitHub output key: {key!r}")
        if "\n" in value or "\r" in value:
            raise ValueError(f"GitHub output value for {key!r} must be single-line")
        lines.append(f"{key}={value}\n")
    with path.open("a", encoding="utf-8") as handle:
        handle.writelines(lines)


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--event",
        default=os.environ.get("GITHUB_EVENT_NAME", ""),
        help="GitHub Actions event name (default: GITHUB_EVENT_NAME)",
    )
    parser.add_argument(
        "--base",
        default=os.environ.get("PR_BASE_SHA", ""),
        help="Pull request base commit SHA (default: PR_BASE_SHA)",
    )
    parser.add_argument(
        "--head",
        default="HEAD",
        help="Head commit to compare against base (default: HEAD)",
    )
    parser.add_argument(
        "--repository",
        default=".",
        help="Git repository path (default: current directory)",
    )
    parser.add_argument(
        "--github-output",
        type=Path,
        help="Optional GitHub Actions output file path to append outputs to",
    )
    parser.add_argument(
        "--json",
        action="store_true",
        dest="as_json",
        help="Print classification result as JSON instead of key=value lines",
    )
    return parser


def main(argv: list[str] | None = None) -> int:
    args = build_parser().parse_args(argv)
    classification, changed = classify_repository(
        Path(args.repository),
        args.event,
        args.base or None,
        args.head,
    )
    outputs = classification.outputs()
    if args.github_output is not None:
        write_github_output(args.github_output, outputs)

    if args.as_json:
        print(json.dumps(outputs, indent=2, sort_keys=True))
    else:
        for key, value in outputs.items():
            print(f"{key}={value}")

    if args.event == "pull_request":
        print(f"ci-changes: inspected {len(changed)} changed file(s) -> {classification.reason}", file=sys.stderr)
    return 0


if __name__ == "__main__":
    sys.exit(main())
