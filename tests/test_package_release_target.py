"""Package release target resolution, SHA-256 revision handling, and release-plan dry-run checks."""

import importlib.util
import json
from pathlib import Path
import subprocess
import tempfile
import unittest
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[1]
SPEC = importlib.util.spec_from_file_location("check_package", ROOT / "tools/check-package.py")
package = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(package)


class ReleaseTargetTest(unittest.TestCase):
    def test_installation_inputs_come_from_the_selected_tree_even_when_checkout_differs(self):
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            subprocess.run(["git", "init", "--quiet"], cwd=repo, check=True)
            requirements = {"require": ["app/runtime"], "require-dev": {"app/tool": "^1.0@beta"}}
            command = "composer require app/runtime && composer require --dev 'app/tool:^1.0@beta'"
            policy = repo / "tools/consumer-requirements.json"
            site = repo / "website/site.json"
            for path, value in ((policy, requirements), (site, {"install": {"command": command}})):
                path.parent.mkdir()
                path.write_text(json.dumps(value))
            subprocess.run(["git", "add", "tools", "website"], cwd=repo, check=True)
            selected = subprocess.check_output(["git", "write-tree"], cwd=repo, text=True).strip()

            policy.write_text('{"require": ["app/checkout-only"], "require-dev": {}}')
            site.write_text('{"install": {"command": "composer require app/checkout-only"}}')
            with patch.object(package, "ROOT", repo):
                self.assertEqual((requirements, command), package.consumer_setup(selected))

    def target(self, heading, published, requested=None):
        changelog = f"## [Unreleased]\n\n- A subsequent change\n\n## [{heading}] - 2026-11-21\n"
        with patch.object(package, "published_commit", return_value=published):
            return package.release_target(changelog, "checkout", requested)

    def test_unreleased_only_changelog_resolves_to_dev_candidate_or_requested_version(self):
        changelog = "# Changelog\n\n## [Unreleased]\n\n- Initial standalone package.\n"
        self.assertEqual("dev-candidate", package.release_target(changelog, "checkout", None))
        self.assertEqual("dev-candidate", package.release_target(changelog, "checkout", "dev-candidate"))
        self.assertEqual("0.4.0", package.release_target(changelog, "checkout", "0.4.0"))
        with self.assertRaisesRegex(RuntimeError, "--target-version"):
            package.release_target(changelog, "checkout", "v0.4.0")

    def test_the_unshipped_number_is_used_even_with_unreleased_entries(self):
        self.assertEqual("0.4.0", self.target("0.4.0", None))
        self.assertEqual("0.4.0", self.target("0.4.0", "checkout"))
        self.assertEqual("dev-candidate", self.target("0.4.0", "older-tag"))

    def undated(self, changelog, tagged):
        with patch.object(package, "published_commit", side_effect=lambda version: tagged.get(version)):
            try:
                return package.release_target(changelog, "checkout", None)
            except RuntimeError as error:
                self.fail(f"an undated release heading is not read as the release: {error}")

    def test_a_release_heading_is_its_number_without_a_date(self):
        above = "## [Unreleased]\n\n- A subsequent change\n\n## [0.4.1]\n\n- The release's notes\n\n## [0.4.0] - 2026-11-24\n"
        self.assertEqual("0.4.1", self.undated(above, {"0.4.0": "older-tag"}))
        self.assertEqual("0.4.1", self.undated(above, {"0.4.0": "older-tag", "0.4.1": "checkout"}))
        self.assertEqual("dev-candidate", self.undated(above, {"0.4.0": "older-tag", "0.4.1": "older-tag"}))
        self.assertEqual("0.4.1", self.undated("## [Unreleased]\n\n## [0.4.1]\n", {}))

    def test_a_shallow_checkout_recognizes_peeled_tags_and_distinguishes_lookup_failure(self):
        missing = subprocess.CompletedProcess([], 1, "")
        tag = "refs/tags/0.4.0"
        for output, expected in (
            ("", None),
            (f"commit\t{tag}\n", "commit"),
            (f"tag-object\t{tag}\ncommit\t{tag}^{{}}\n", "commit"),
        ):
            found = subprocess.CompletedProcess([], 0, output)
            with self.subTest(output=output), patch.object(package.subprocess, "run", side_effect=[missing, found]):
                self.assertEqual(expected, package.published_commit("0.4.0"))
        with patch.object(package.subprocess, "run", side_effect=[missing, missing]), self.assertRaisesRegex(RuntimeError, "Cannot check"):
            package.published_commit("0.4.0")

    def test_release_numbers_can_skip_and_replay_avoids_tag_lookup(self):
        self.assertEqual("0.9.9", self.target("0.4.0", "older-tag", "0.9.9"))
        for frozen in ("0.4.0", "dev-candidate", "0.9.9", "1.0.0"):
            with patch.object(package, "published_commit", side_effect=AssertionError("replay looked up the tag")):
                self.assertEqual(frozen, package.release_target("## [0.4.0] - 2026-11-21", "checkout", frozen))

    def test_rejects_invalid_or_contradictory_versions(self):
        for value in ("0.4.0-rc.1", "v0.4.0", "00.4.0", "0.3.9"):
            with self.subTest(value=value), self.assertRaisesRegex(RuntimeError, "--target-version"):
                self.target("0.4.0", "older-tag", value)
        with self.assertRaisesRegex(RuntimeError, "release heading"):
            package.release_target("# Changelog\n\nNo headings here.\n", "checkout", None)

    def test_revision_pattern_accepts_sha1_and_sha256_only(self):
        self.assertRegex("a" * 40, f"^{package.COMMIT_SHA}$")
        self.assertRegex("b" * 64, f"^{package.COMMIT_SHA}$")
        for invalid in ("a" * 39, "a" * 41, "b" * 63, "b" * 65, "z" * 40, "z" * 64):
            with self.subTest(invalid=invalid):
                self.assertNotRegex(invalid, f"^{package.COMMIT_SHA}$")

    def test_discard_passed_scenario_removes_completed_trees_without_following_symlinks(self):
        with tempfile.TemporaryDirectory() as root_dir:
            root = Path(root_dir)
            scenario = root / "scenario"
            (scenario / "vendor/pkg").mkdir(parents=True)
            (scenario / "vendor/pkg/file.php").write_text("<?php\n")
            archive = root / "uxor-0.0.0.tar"
            archive.write_bytes(b"tar")
            external = root / "keep"
            external.mkdir()
            (external / "data.txt").write_text("preserved")
            link = root / "link-dir"
            link.symlink_to(external)

            package.discard_passed_scenario(scenario, archive, link, root / "missing")

            self.assertFalse(scenario.exists())
            self.assertFalse(archive.exists())
            self.assertFalse(link.exists() or link.is_symlink())
            self.assertEqual("preserved", (external / "data.txt").read_text())

    def test_release_plan_dry_run_supports_sha256_repositories(self):
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            env = {
                "GIT_AUTHOR_NAME": "Fixture Human",
                "GIT_AUTHOR_EMAIL": "human@example.test",
                "GIT_COMMITTER_NAME": "Fixture Human",
                "GIT_COMMITTER_EMAIL": "human@example.test",
                "PATH": "/usr/bin:/bin",
            }
            subprocess.run(["git", "init", "--quiet", "--object-format=sha256", "--initial-branch=main"], cwd=repo, check=True)
            (repo / "CHANGELOG.md").write_text("# Changelog\n\n## [Unreleased]\n\n- Pending.\n")
            subprocess.run(["git", "add", "CHANGELOG.md"], cwd=repo, check=True)
            subprocess.run(["git", "commit", "--quiet", "-m", "chore: init"], cwd=repo, env=env, check=True)

            (repo / "CHANGELOG.md").write_text("# Changelog\n\n## [Unreleased]\n\n## [0.4.0]\n\n- First standalone release.\n")
            subprocess.run(["git", "add", "CHANGELOG.md"], cwd=repo, check=True)
            subprocess.run(["git", "commit", "--quiet", "-m", "chore(release): prepare 0.4.0"], cwd=repo, env=env, check=True)
            head = subprocess.check_output(["git", "rev-parse", "HEAD"], cwd=repo, text=True).strip()
            self.assertEqual(64, len(head))

            notes_dir = repo / "notes"
            result = subprocess.run(
                [str(ROOT / "tools/release-plan.sh"), "--dry-run", "--ref", head, "--notes-dir", str(notes_dir), "--expect", "0.4.0"],
                cwd=repo,
                capture_output=True,
                text=True,
                check=False,
            )
            self.assertEqual(0, result.returncode, result.stderr)
            self.assertIn(f"commit:         {head}", result.stdout)
            self.assertIn("First standalone release.", (notes_dir / "0.4.0.md").read_text())


if __name__ == "__main__":
    unittest.main()
