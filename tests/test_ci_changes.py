"""Unit and Git-integration tests for the fail-closed CI path classifier."""

from __future__ import annotations

import importlib.util
import io
import json
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[1]


def _load_module(name: str, relative_path: str):
    spec = importlib.util.spec_from_file_location(name, ROOT / relative_path)
    module = importlib.util.module_from_spec(spec)
    assert spec.loader is not None
    sys.modules[name] = module
    spec.loader.exec_module(module)
    return module


ci_changes = _load_module("ci_changes", "tools/ci-changes.py")
check_package = _load_module("check_package_for_ci_changes", "tools/check-package.py")


class ClassifyPathsTest(unittest.TestCase):
    def test_pure_repo_docs_pull_request_skips_archive_consumer(self):
        expected_docs = (
            "AGENTS.md",
            "CONTRIBUTING.md",
            "SECURITY.md",
            "CHANGELOG.md",
            "docs/repository-gates.md",
            ".github/pull_request_template.md",
            ".github/CODEOWNERS",
        )
        self.assertEqual(frozenset(expected_docs), ci_changes.REPO_DOCS_ONLY_PATHS)

        for path in expected_docs:
            with self.subTest(path=path):
                result = ci_changes.classify_paths("pull_request", [path])
                self.assertTrue(result.lint)
                self.assertTrue(result.test)
                self.assertFalse(result.archive_consumer)
                self.assertEqual("repo-docs-only pull request", result.reason)

        combined = ci_changes.classify_paths("pull_request", list(expected_docs))
        self.assertTrue(combined.lint)
        self.assertTrue(combined.test)
        self.assertFalse(combined.archive_consumer)

    def test_package_tooling_workflow_and_unknown_paths_run_all_lanes(self):
        full_run_paths = (
            "src/Config.php",
            "bin/uxor",
            "config/services.php",
            "resources/uxor/index.json",
            "resources/workflows/customer-management.md",
            "skills/uxor-setup/SKILL.md",
            "composer.json",
            "README.md",
            "OPERATIONS.md",
            "INSTRUCTIONS.md",
            "LICENSE",
            "NOTICE",
            "tools/ci-changes.py",
            "tools/check-package.py",
            "tools/release-plan.sh",
            "tests/ConfigTest.php",
            "tests/test_ci_changes.py",
            ".gitattributes",
            ".github/workflows/ci.yml",
            ".github/workflows/customer-workflow.yml",
            "dev/check-workflow.sh",
            "scripts/check_attribution.py",
            "phpunit.xml.dist",
            "docs/new-guide.md",
            "UNKNOWN.md",
            "./AGENTS.md",
            "/AGENTS.md",
            "../AGENTS.md",
            "docs\\repository-gates.md",
            "AGENTS.md ",
            "",
        )
        for path in full_run_paths:
            with self.subTest(path=path):
                result = ci_changes.classify_paths("pull_request", [path])
                self.assertTrue(result.lint)
                self.assertTrue(result.test)
                self.assertTrue(result.archive_consumer)

        mixed = ci_changes.classify_paths("pull_request", ["AGENTS.md", "src/Config.php"])
        self.assertTrue(mixed.archive_consumer)
        mixed_shipped_doc = ci_changes.classify_paths("pull_request", ["CHANGELOG.md", "README.md"])
        self.assertTrue(mixed_shipped_doc.archive_consumer)

    def test_non_pull_request_events_always_run_all_lanes(self):
        for event, expected_label in (
            ("push", "push"),
            ("workflow_dispatch", "workflow_dispatch"),
            ("schedule", "schedule"),
            ("", "unknown"),
            ("pull_request_target", "pull_request_target"),
            ("evil\ninjection", "unknown"),
        ):
            with self.subTest(event=event):
                result = ci_changes.classify_paths(event, ["AGENTS.md"])
                self.assertTrue(result.lint)
                self.assertTrue(result.test)
                self.assertTrue(result.archive_consumer)
                self.assertEqual(f"full run for {expected_label} event", result.reason)
                self.assertNotIn("\n", result.reason)
                self.assertNotIn("\r", result.reason)

    def test_empty_or_missing_diff_fails_closed(self):
        empty = ci_changes.classify_paths("pull_request", [])
        self.assertTrue(empty.lint)
        self.assertTrue(empty.test)
        self.assertTrue(empty.archive_consumer)
        self.assertIn("empty diff", empty.reason)

        missing = ci_changes.classify_paths("pull_request", None)
        self.assertTrue(missing.lint)
        self.assertTrue(missing.test)
        self.assertTrue(missing.archive_consumer)
        self.assertIn("unavailable", missing.reason)

    def test_allowlist_and_classifier_respect_package_export_boundaries(self):
        self.assertTrue(check_package.development_only("tools/ci-changes.py"))
        self.assertTrue(check_package.development_only("tests/test_ci_changes.py"))
        for path in ci_changes.REPO_DOCS_ONLY_PATHS:
            with self.subTest(path=path):
                self.assertTrue(
                    check_package.development_only(path),
                    f"Allowlisted docs path {path!r} must never be part of the shipped package payload",
                )


class GitRepositoryClassifierTest(unittest.TestCase):
    GIT_ENV = {
        "GIT_AUTHOR_NAME": "Fixture Human",
        "GIT_AUTHOR_EMAIL": "human@example.test",
        "GIT_COMMITTER_NAME": "Fixture Human",
        "GIT_COMMITTER_EMAIL": "human@example.test",
        "PATH": "/usr/bin:/bin",
    }

    def _init_repo(self, root: Path, *, object_format: str = "sha1") -> str:
        subprocess.run(
            ["git", "init", "--quiet", f"--object-format={object_format}", "--initial-branch=main"],
            cwd=root,
            check=True,
        )
        (root / "AGENTS.md").write_text("# Agents\n", encoding="utf-8")
        (root / "README.md").write_text("# README\n", encoding="utf-8")
        (root / "docs").mkdir()
        (root / "docs/repository-gates.md").write_text("# Gates\n", encoding="utf-8")
        (root / "src").mkdir()
        (root / "src/Config.php").write_text("<?php\n", encoding="utf-8")
        subprocess.run(["git", "add", "."], cwd=root, check=True)
        subprocess.run(["git", "commit", "--quiet", "-m", "chore: initial"], cwd=root, env=self.GIT_ENV, check=True)
        return self._rev(root, "HEAD")

    def _commit(self, root: Path, message: str, *, allow_empty: bool = False) -> str:
        args = ["git", "commit", "--quiet", "-m", message]
        if allow_empty:
            args.append("--allow-empty")
        subprocess.run(args, cwd=root, env=self.GIT_ENV, check=True)
        return self._rev(root, "HEAD")

    @staticmethod
    def _rev(root: Path, ref: str) -> str:
        return subprocess.check_output(["git", "rev-parse", ref], cwd=root, text=True).strip()

    def test_docs_only_pr_and_code_pr_in_real_git_repo(self):
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            base = self._init_repo(repo)

            (repo / "AGENTS.md").write_text("# Agents\nUpdated.\n", encoding="utf-8")
            (repo / "docs/repository-gates.md").write_text("# Gates\nUpdated.\n", encoding="utf-8")
            subprocess.run(["git", "add", "."], cwd=repo, check=True)
            docs_head = self._commit(repo, "docs: update repo guidance")

            result, changed = ci_changes.classify_repository(repo, "pull_request", base, docs_head)
            self.assertFalse(result.archive_consumer)
            self.assertEqual({"AGENTS.md", "docs/repository-gates.md"}, set(changed))

            # Push to main runs everything even for the exact same docs-only diff.
            push_result, _ = ci_changes.classify_repository(repo, "push", base, docs_head)
            self.assertTrue(push_result.archive_consumer)

            # Touching a shipped file switches archive_consumer on.
            (repo / "src/Config.php").write_text("<?php // change\n", encoding="utf-8")
            subprocess.run(["git", "add", "src/Config.php"], cwd=repo, check=True)
            code_head = self._commit(repo, "feat: touch src")

            code_result, code_changed = ci_changes.classify_repository(repo, "pull_request", base, code_head)
            self.assertTrue(code_result.archive_consumer)
            self.assertIn("src/Config.php", code_changed)

    def test_rename_from_shipped_file_to_docs_file_runs_all_lanes(self):
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            base = self._init_repo(repo)

            subprocess.run(["git", "mv", "-f", "README.md", "AGENTS.md"], cwd=repo, check=True)
            head = self._commit(repo, "chore: replace AGENTS with README")

            result, changed = ci_changes.classify_repository(repo, "pull_request", base, head)
            self.assertIn("README.md", changed)
            self.assertTrue(result.archive_consumer)

    def test_empty_commit_invalid_or_non_ancestor_base_fails_closed(self):
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            base = self._init_repo(repo)
            empty_head = self._commit(repo, "chore: empty", allow_empty=True)

            empty_result, _ = ci_changes.classify_repository(repo, "pull_request", base, empty_head)
            self.assertTrue(empty_result.archive_consumer)
            self.assertIn("empty diff", empty_result.reason)

            # Missing base fails closed.
            missing_base, _ = ci_changes.classify_repository(repo, "pull_request", None, empty_head)
            self.assertTrue(missing_base.archive_consumer)
            self.assertIn("missing base", missing_base.reason)

            # Invalid SHA fails closed.
            with patch("sys.stderr", new_callable=io.StringIO):
                bad_sha, _ = ci_changes.classify_repository(repo, "pull_request", "not-a-sha", empty_head)
            self.assertTrue(bad_sha.archive_consumer)
            self.assertIn("invalid base", bad_sha.reason)

            # Non-ancestor (reversed base and head) fails closed.
            with patch("sys.stderr", new_callable=io.StringIO):
                non_ancestor, _ = ci_changes.classify_repository(repo, "pull_request", empty_head, base)
            self.assertTrue(non_ancestor.archive_consumer)
            self.assertIn("not an ancestor", non_ancestor.reason)

    def test_sha256_repository_and_cli_github_output(self):
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            base = self._init_repo(repo, object_format="sha256")
            self.assertEqual(64, len(base))

            (repo / "CONTRIBUTING.md").write_text("# Contributing\n", encoding="utf-8")
            subprocess.run(["git", "add", "CONTRIBUTING.md"], cwd=repo, check=True)
            self._commit(repo, "docs: update contributing")

            gh_output = repo / "github_output.txt"
            stdout = io.StringIO()
            stderr = io.StringIO()
            with patch("sys.stdout", stdout), patch("sys.stderr", stderr):
                rc = ci_changes.main(
                    [
                        "--event",
                        "pull_request",
                        "--base",
                        base,
                        "--head",
                        "HEAD",
                        "--repository",
                        str(repo),
                        "--github-output",
                        str(gh_output),
                    ]
                )
            self.assertEqual(0, rc)
            lines = dict(line.split("=", 1) for line in gh_output.read_text(encoding="utf-8").splitlines())
            self.assertEqual(
                {
                    "lint": "true",
                    "test": "true",
                    "archive_consumer": "false",
                    "reason": "repo-docs-only pull request",
                },
                lines,
            )

            json_out = io.StringIO()
            with patch("sys.stdout", json_out), patch("sys.stderr", io.StringIO()):
                rc_json = ci_changes.main(
                    [
                        "--event",
                        "workflow_dispatch",
                        "--repository",
                        str(repo),
                        "--json",
                    ]
                )
            self.assertEqual(0, rc_json)
            parsed = json.loads(json_out.getvalue())
            self.assertEqual("true", parsed["archive_consumer"])
            self.assertEqual("full run for workflow_dispatch event", parsed["reason"])

    def test_write_github_output_rejects_multiline_values_and_invalid_keys(self):
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp) / "out.txt"
            with self.assertRaises(ValueError):
                ci_changes.write_github_output(out, {"reason": "line1\narchive_consumer=false"})
            with self.assertRaises(ValueError):
                ci_changes.write_github_output(out, {"BAD-KEY": "true"})


if __name__ == "__main__":
    unittest.main()
