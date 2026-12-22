#!/usr/bin/env python3
"""Verify the exported Composer archive of minspec/uxor-companion and optional real consumer installation.

The archive is `git archive HEAD` (or `--revision`), checked against an explicit allowlist and
denylist kept independent of `.gitattributes` so this script is the oracle for what the export
rules must produce. With `--consumer`, installs the exported tarball via Composer into a
throwaway consumer project and exercises both `vendor/bin/uxor` and `vendor/bin/mate`.
A separate Symfony skeleton checks the documented Flex setup and a clean production boot.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import posixpath
import re
import shlex
import shutil
import subprocess
import sys
import tarfile
import tempfile
from urllib.parse import unquote, urlsplit


ROOT = Path(__file__).resolve().parents[1]
PACKAGE_NAME = "minspec/uxor-companion"
UPSTREAM = "https://github.com/minspec/uxor-companion.git"
RELEASE_NUMBER = r"(?:0|[1-9][0-9]*)(?:\.(?:0|[1-9][0-9]*)){2}"
COMMIT_SHA = r"(?:[0-9a-fA-F]{40}|[0-9a-fA-F]{64})"

# Development-only content: no exported path may be inside these directories or be one of these files.
DEVELOPMENT_DIRECTORIES = (
    ".agents",
    ".claude",
    ".git",
    ".github",
    ".phpunit.cache",
    "dev",
    "docs",
    "out",
    "scripts",
    "tests",
    "tools",
    "var",
    "vendor",
    "website",
)
DEVELOPMENT_FILES = {
    ".editorconfig",
    ".gitattributes",
    ".gitignore",
    "AGENTS.md",
    "CHANGELOG.md",
    "CONTRIBUTING.md",
    "SECURITY.md",
    "composer.lock",
    "phpunit.xml.dist",
}

# Shipped package payload allowlist: anything outside these root files and directories is refused.
SHIPPED_DIRECTORIES = ("bin", "config", "resources", "skills", "src")
ROOT_FILES = {"INSTRUCTIONS.md", "LICENSE", "NOTICE", "OPERATIONS.md", "README.md", "composer.json"}
ENTRY_DOCUMENTS = ("README.md", "OPERATIONS.md", "INSTRUCTIONS.md")
REQUIRED_FILES = (
    "composer.json",
    "LICENSE",
    "NOTICE",
    "README.md",
    "INSTRUCTIONS.md",
    "OPERATIONS.md",
    "bin/uxor",
    "config/services.php",
    "resources/uxor/index.json",
    "resources/browser/diagnostics.mjs",
    "resources/workflows/customer-management.md",
)
PACKAGE_INSTRUCTIONS_HEADING = "Building with UXor"
MATE_TOOLS = (
    "uxor_catalog",
    "uxor_component",
    "uxor_doctor",
    "uxor_plan",
    "uxor_project",
    "uxor_reference",
    "uxor_workflow",
)
SKILL_NAMES = ("uxor-build", "uxor-setup", "uxor-verify")


def composer_command() -> list[str]:
    """Run Composer; a PHAR or PHP script runs with PHP_BIN when it is set."""
    executable = os.environ.get("COMPOSER_BIN", "composer")
    resolved = shutil.which(executable) or executable
    if executable.endswith(".phar") or is_php_script(Path(resolved)):
        return [os.environ.get("PHP_BIN", "php"), resolved]
    return [executable]


def is_php_script(path: Path) -> bool:
    try:
        with path.open("rb") as script:
            first_line = script.readline(256)
    except OSError:
        return False
    return first_line.startswith(b"#!") and b"php" in first_line


def development_only(path: str) -> bool:
    if path in DEVELOPMENT_FILES:
        return True
    return any(path == directory or path.startswith(directory + "/") for directory in DEVELOPMENT_DIRECTORIES)


def source_files(revision: str) -> list[str]:
    """Committed source files at revision."""
    listed = subprocess.check_output(["git", "ls-tree", "-r", "-z", "--name-only", revision], cwd=ROOT)
    return [os.fsdecode(path) for path in listed.split(b"\0") if path]


def as_list(value) -> list[str]:
    if value is None:
        return []
    return [value] if isinstance(value, str) else list(value)


def entry_document_links(markdown: str):
    """Relative file links from inline Markdown and reference definitions in shipped guides."""
    destination = r"(?:<([^>]+)>|([^\s)]+))"
    link = re.compile(r"(?:\]\(\s*|^ {0,3}\[[^\]]+\]:\s*)" + destination)
    fence = ""
    for line in markdown.splitlines():
        marker = re.match(r"^ {0,3}(`{3,}|~{3,})(.*)$", line)
        if marker:
            run, tail = marker.groups()
            if not fence:
                fence = run
            elif run.startswith(fence) and not tail.strip():
                fence = ""
            continue
        if fence or line.startswith(("    ", "\t")):
            continue
        prose = re.sub(r"(?<!`)(`+)(?!`).*?(?<!`)\1(?!`)", "", line)
        for match in link.finditer(prose):
            target = urlsplit(match.group(1) or match.group(2))
            if target.path and not (target.scheme or target.netloc or target.path.startswith("/")):
                yield unquote(target.path)


def check_archive(archive: Path, revision: str) -> int:
    """Validate strict allowlist/denylist, required files, links, and Composer/Mate metadata."""
    with tarfile.open(archive, mode="r:") as package:
        paths: dict[str, tarfile.TarInfo] = {}
        for member in package.getmembers():
            path = PurePosixPath(member.name)
            if path.is_absolute() or ".." in path.parts:
                raise RuntimeError(f"Unsafe archive path: {member.name}")
            normalized = path.as_posix().removeprefix("./")
            if normalized == ".":
                continue
            if member.issym() or member.islnk():
                raise RuntimeError(f"Package must contain portable regular files: {normalized}")
            if not (member.isfile() or member.isdir()):
                raise RuntimeError(f"Package must contain only regular files and directories: {normalized}")
            if development_only(normalized):
                raise RuntimeError(f"Development-only content exported: {normalized}")
            paths[normalized] = member

        for name, entry in paths.items():
            if not entry.isfile():
                continue
            parts = PurePosixPath(name).parts
            if name in ROOT_FILES or (len(parts) >= 2 and parts[0] in SHIPPED_DIRECTORIES):
                continue
            raise RuntimeError(f"Unexpected file exported outside package allowlist: {name}")

        def exported_file(name: str) -> bool:
            return name in paths and paths[name].isfile()

        def exported_directory(name: str) -> bool:
            prefix = name.rstrip("/") + "/"
            return any(path.startswith(prefix) and entry.isfile() for path, entry in paths.items())

        tracked = source_files(revision)
        shipped_prefixes = tuple(f"{directory}/" for directory in SHIPPED_DIRECTORIES)
        shipped_tracked = [name for name in tracked if name.startswith(shipped_prefixes)]
        for required in (*REQUIRED_FILES, *shipped_tracked):
            if not exported_file(required):
                raise RuntimeError(f"Required file missing from the archive: {required}")

        for document in ENTRY_DOCUMENTS:
            content = package.extractfile(paths[document])
            if content is None:
                raise RuntimeError(f"Cannot read archived document: {document}")
            for target in entry_document_links(content.read().decode("utf-8")):
                resolved = posixpath.normpath(posixpath.join(posixpath.dirname(document), target))
                if resolved != "." and resolved not in paths:
                    raise RuntimeError(f"Broken relative link in archived {document}: {target} resolves to {resolved}")

        instructions = package.extractfile(paths["INSTRUCTIONS.md"])
        if instructions is None or PACKAGE_INSTRUCTIONS_HEADING not in instructions.read().decode("utf-8"):
            raise RuntimeError("The archive lacks the UXor instructions heading that identifies Mate's installed guidance")

        manifest_file = package.extractfile(paths["composer.json"])
        if manifest_file is None:
            raise RuntimeError("Cannot read exported Composer metadata")
        manifest = json.load(manifest_file)
        if manifest.get("name") != PACKAGE_NAME:
            raise RuntimeError(f"Unexpected Composer package identity: {manifest.get('name')!r}")

        executables = as_list(manifest.get("bin"))
        if not executables:
            raise RuntimeError("The Composer package declares no executable")
        for executable in executables:
            if not exported_file(executable):
                raise RuntimeError(f"Declared Composer executable missing from the archive: {executable}")
            if not paths[executable].mode & 0o111:
                raise RuntimeError(f"Declared Composer executable is not executable in the archive: {executable}")

        namespaces = manifest.get("autoload", {}).get("psr-4", {})
        if not namespaces:
            raise RuntimeError("The Composer package declares no PSR-4 autoloading")
        for namespace_path in namespaces.values():
            for path in as_list(namespace_path):
                if not exported_directory(path):
                    raise RuntimeError(f"Autoload directory missing from the archive: {path}")

        mate = manifest.get("extra", {}).get("ai-mate")
        if not isinstance(mate, dict):
            raise RuntimeError("The Composer package declares no Mate extension (extra.ai-mate)")
        for key in ("scan-dirs", "includes", "instructions", "skills"):
            declared = as_list(mate.get(key))
            if not declared:
                raise RuntimeError(f"The Mate extension declares no {key}")
            for path in declared:
                if not (exported_file(path) or exported_directory(path)):
                    raise RuntimeError(f"Mate extension path ({key}) missing from the archive: {path}")

    return sum(entry.isfile() for entry in paths.values())


def execute(
    arguments: list[str], cwd: Path, *, capture: bool = False, allowed: tuple[int, ...] = (0,), env: dict | None = None
) -> subprocess.CompletedProcess:
    result = subprocess.run(
        arguments,
        cwd=cwd,
        env=env,
        text=True,
        stdout=subprocess.PIPE if capture else None,
        stderr=subprocess.PIPE if capture else None,
        check=False,
    )
    if result.returncode not in allowed:
        detail = (result.stderr or result.stdout or "").strip()
        raise RuntimeError(f"Command failed ({result.returncode}): {' '.join(arguments)}" + (f"\n{detail}" if detail else ""))
    return result


def operation_result(payload, operation: str):
    """Require the Mate untrusted-data envelope around a project operation."""
    if isinstance(payload, str):
        try:
            payload = json.loads(payload)
        except json.JSONDecodeError:
            return None
    if isinstance(payload, dict):
        result = payload.get("untrusted_data")
        if isinstance(result, dict) and result.get("operation") == operation and payload.get("_security_notice"):
            return result
        children = payload.values()
    elif isinstance(payload, list):
        children = payload
    else:
        return None
    for child in children:
        result = operation_result(child, operation)
        if result is not None:
            return result
    return None


def published_commit(version: str) -> str | None:
    """Resolve a lightweight or annotated release tag, also in a shallow checkout with no tags."""
    ref = f"refs/tags/{version}"
    local = subprocess.run(
        ["git", "rev-parse", "--verify", "--quiet", ref + "^{commit}"],
        cwd=ROOT,
        text=True,
        stdout=subprocess.PIPE,
        check=False,
    )
    if local.returncode == 0:
        return local.stdout.strip()
    lookup = subprocess.run(
        ["git", "ls-remote", "--tags", UPSTREAM, ref, ref + "^{}"],
        cwd=ROOT,
        text=True,
        stdout=subprocess.PIPE,
        check=False,
    )
    if lookup.returncode:
        raise RuntimeError(
            f"Cannot check whether {version} was released. Fetch the release tag or supply --target-version."
        )
    refs = {name: sha for sha, name in (line.split() for line in lookup.stdout.splitlines())}
    return refs.get(ref + "^{}", refs.get(ref))


def release_target(changelog: str, revision: str, requested: str | None) -> str:
    """Choose the Composer version identity for the archived commit."""
    heading = re.search(rf"^## \[({RELEASE_NUMBER})\](?: - \d{{4}}-\d{{2}}-\d{{2}})?$", changelog, re.MULTILINE)
    if not heading:
        if not re.search(r"^## \[Unreleased\]$", changelog, re.MULTILINE):
            raise RuntimeError("The candidate's CHANGELOG.md has no release heading")
        if requested is None:
            return "dev-candidate"
        if requested != "dev-candidate" and not re.fullmatch(RELEASE_NUMBER, requested):
            raise RuntimeError("--target-version must be a release number X.Y.Z or dev-candidate")
        return requested

    declared = heading[1]
    if requested is None:
        released = published_commit(declared)
        return declared if released is None or released == revision else "dev-candidate"

    if requested != "dev-candidate" and not re.fullmatch(RELEASE_NUMBER, requested):
        raise RuntimeError("--target-version must be a release number X.Y.Z or dev-candidate")
    if requested != "dev-candidate":
        requested_tuple = tuple(map(int, requested.split(".")))
        declared_tuple = tuple(map(int, declared.split(".")))
        if requested_tuple < declared_tuple:
            raise RuntimeError(f"--target-version precedes the checkout's declared version {declared}")
    return requested


def archive_repository(archive: Path, *, version: str | None = None) -> dict:
    with tarfile.open(archive, mode="r:") as package:
        exported = package.extractfile("composer.json")
        if exported is None:
            raise RuntimeError("Archive Composer metadata cannot be read")
        dependency = json.load(exported)
    if version is not None:
        dependency["version"] = version
    dependency["dist"] = {
        "type": "tar",
        "url": archive.as_uri(),
        "shasum": hashlib.sha1(archive.read_bytes(), usedforsecurity=False).hexdigest(),
    }
    return {"type": "package", "package": dependency}


def discard_passed_scenario(*paths: Path) -> None:
    """Remove completed temporary scenario directories/files without following symlinks."""
    for path in paths:
        if path.is_symlink() or path.is_file():
            path.unlink()
        elif path.is_dir():
            shutil.rmtree(path)


def consumer_setup(revision: str) -> tuple[dict, str]:
    """Read both applications' inputs from the same revision as the exported package."""
    def read_json(path: str) -> dict:
        return json.loads(execute(["git", "show", f"{revision}:{path}"], ROOT, capture=True).stdout)

    return read_json("tools/consumer-requirements.json"), read_json("website/site.json")["install"]["command"]


def check_initial_setup(app: Path, php: str, *, automatic: bool) -> None:
    """Verify the initial install before running any manual Mate initialization or discovery."""
    paths = ("mago.toml", ".symple", "mate/config.php", "mate/extensions.php")
    if not automatic:
        for path in (*paths, "AGENTS.md", "CLAUDE.md", ".agents/skills", ".claude/skills"):
            if (app / path).exists():
                raise RuntimeError(f"Setup created {path} in a fresh application with automatic setup disabled")
        return

    for path in paths:
        present = (app / path).is_dir() if path == ".symple" else (app / path).is_file()
        if not present:
            raise RuntimeError(f"Missing {path} after automatic Symple setup")
    execute([php, str(ROOT / "tools/check-skill-headers.php"), *SKILL_NAMES], app)
    result = execute(
        [php, "vendor/bin/mate", "tools:call", "uxor_catalog", "--query=kbd", "--format=json"],
        app,
        capture=True,
    )
    catalog = operation_result(result.stdout, "catalog")
    if not catalog or catalog.get("status") != "completed" or not any(
        item["name"] == "kbd" for item in catalog["data"]["items"]
    ):
        raise RuntimeError("Automatic Mate discovery did not provide the UXor keyboard shortcut lookup")


def check_flex_install(archive: Path, temporary: Path, version: str, requirements: dict, command: str) -> None:
    """Run the documented application setup, then boot a separate clean production install."""
    dev = temporary / "skeleton"
    prod = temporary / "production"
    php = os.environ.get("PHP_BIN", "php")
    composer = [*composer_command(), "--no-interaction"]
    execute([*composer, "create-project", "symfony/skeleton:8.2.*", dev.name, "--no-progress"], temporary)

    # Resolve Companion from the exact archive under test, including unreleased dev-candidate builds.
    manifest = dev / "composer.json"
    project = json.loads(manifest.read_text())
    project["repositories"] = [archive_repository(archive, version=version)]
    manifest.write_text(json.dumps(project, indent=4) + "\n")

    # Run the steps published by this revision without a shell. Only a dev
    # candidate needs a different selector from the published release range.
    for step in command.split(" && "):
        args = shlex.split(step)
        if args[:2] not in (["composer", "require"], ["composer", "config"]):
            raise RuntimeError("Expected Composer require or config in the generated installation steps")
        if version == "dev-candidate":
            args = [f"{PACKAGE_NAME}:{version}" if arg.startswith(f"{PACKAGE_NAME}:") else arg for arg in args]
        execute([*composer, *args[1:]], dev)

    project = json.loads(manifest.read_text())
    if project.get("minimum-stability", "stable") != "stable":
        raise RuntimeError("The application must keep Composer's stable default")
    for requirement in requirements["require"]:
        name, _, constraint = requirement.partition(":")
        if name not in project["require"] or (constraint and project["require"][name] != constraint):
            raise RuntimeError(f"The application must keep {requirement} in require")
    if PACKAGE_NAME not in project["require-dev"]:
        raise RuntimeError("The application must keep Companion in require-dev")
    if not requirements["require-dev"].items() <= project["require-dev"].items():
        raise RuntimeError("Expected the documented package-specific Mate beta allowances")
    lock = json.loads((dev / "composer.lock").read_text())
    packages = {entry["name"]: entry for entry in lock["packages-dev"]}
    tools = {PACKAGE_NAME, "minspec/symple", "symfony/ai-mate", "symfony/ux-toolkit", "carthage-software/mago"}
    if missing := tools.difference(packages):
        raise RuntimeError(f"Expected development tools in packages-dev: {sorted(missing)}")
    if packages[PACKAGE_NAME]["dist"]["url"] != archive.as_uri():
        raise RuntimeError("The Flex application did not lock the tested archive")
    if "auto-setup" in project.get("extra", {}).get("symple", {}):
        raise RuntimeError("The published installation must exercise Symple's default setup policy")
    # Historical Companion archives can still resolve Symple 0.2.0, whose default was manual.
    symple_version = packages["minspec/symple"]["version"].removeprefix("v")
    check_initial_setup(dev, php, automatic=symple_version != "0.2.0")

    (dev / "templates/components").mkdir(exist_ok=True)
    (dev / "templates/components/Ready.html.twig").write_text("<p>Production ready</p>\n")
    (dev / "templates/ready.html.twig").write_text("<twig:Ready />\n")
    (dev / "config/routes/ready.yaml").write_text(r"""ready:
    path: /ready
    controller: Symfony\Bundle\FrameworkBundle\Controller\TemplateController
    defaults: { template: ready.html.twig }

when@test:
    test_only:
        path: /test-only
        controller: Symfony\Bundle\FrameworkBundle\Controller\TemplateController
        defaults: { template: ready.html.twig }
""")
    execute([php, "bin/console", "debug:router", "test_only", "--env=test"], dev, capture=True)
    execute([php, "bin/console", "debug:router", "_profiler_home", "--env=dev"], dev, capture=True)

    # Bring Flex's registrations and scripts across, never the dev vendor tree, cache or compiled assets.
    prod.mkdir()
    for path in ("composer.json", "composer.lock", "symfony.lock"):
        shutil.copyfile(dev / path, prod / path)
    for path in ("bin", "config", "src", "templates"):
        shutil.copytree(dev / path, prod / path)
    (prod / "public").mkdir()
    shutil.copyfile(dev / "public/index.php", prod / "public/index.php")
    (prod / ".env").write_text("DEFAULT_URI=http://localhost\n")
    env = dict(os.environ, APP_ENV="prod", APP_DEBUG="0")
    execute([*composer, "install", "--no-dev", "--no-progress"], prod, env=env)
    execute([php, "bin/console", "cache:warmup"], prod, env=env)
    execute([php, "bin/console", "lint:container"], prod, env=env)
    execute([php, "bin/console", "lint:twig", "templates"], prod, env=env)
    installed = json.loads((prod / "vendor/composer/installed.json").read_text())["packages"]
    leaked = {entry["name"] for entry in installed}.intersection(packages)
    if leaked:
        raise RuntimeError(f"Development packages leaked into production: {sorted(leaked)}")
    for name in ("uxor", "mate", "mago", "symple", "symple-browser", "symple-mago"):
        if (prod / "vendor/bin" / name).exists():
            raise RuntimeError(f"Development executable leaked into production: {name}")
    execute([php, str(ROOT / "tools/check-production.php")], prod, env=env, capture=True)
    execute([php, "vendor/bin/uxor", "inspect", "--format=json"], dev, capture=True)
    print("Flex verified: clean production install rendered a Twig component (HTTP 200), without dev tools or routes.")


def check_consumer(archive: Path, temporary: Path, version: str, mate_requirements: dict) -> None:
    """Install the exported archive via Composer into a throwaway consumer and verify CLI + Mate."""
    php = os.environ.get("PHP_BIN", "php")
    consumer = temporary / "consumer"
    consumer.mkdir()
    (consumer / "assets/styles").mkdir(parents=True)
    (consumer / "assets/controllers").mkdir(parents=True)
    (consumer / "assets/styles/app.css").write_text('@import "tailwindcss";\n')
    (consumer / "importmap.php").write_text("<?php return [];\n")
    (consumer / "composer.json").write_text(
        json.dumps(
            {
                "name": "example/uxor-consumer",
                "type": "project",
                "extra": {"symple": {"auto-setup": False}},
                "repositories": [archive_repository(archive, version=version)],
                "require": {
                    "php": ">=8.4",
                },
                "require-dev": {
                    PACKAGE_NAME: version,
                    **mate_requirements,
                },
                "config": {
                    "allow-plugins": {
                        "minspec/symple": True,
                        "symfony/ai-mate-composer-plugin": True,
                    },
                },
            },
            indent=4,
        )
        + "\n"
    )

    execute([*composer_command(), "install", "--prefer-dist", "--no-interaction", "--no-progress"], consumer)

    installed = consumer / "vendor" / PACKAGE_NAME
    if installed.is_symlink() or not installed.is_dir():
        raise RuntimeError(f"Composer did not install {PACKAGE_NAME} as a regular distribution directory")
    installed_meta = json.loads((consumer / "vendor/composer/installed.json").read_text())["packages"]
    pkg_meta = next((p for p in installed_meta if p.get("name") == PACKAGE_NAME), None)
    if pkg_meta is None or pkg_meta.get("installation-source") != "dist":
        raise RuntimeError(f"Installed {PACKAGE_NAME} metadata does not report a dist installation")
    if pkg_meta.get("dist", {}).get("url") != archive.as_uri():
        raise RuntimeError(f"Installed {PACKAGE_NAME} dist URL does not match the exported archive")
    for forbidden in (*DEVELOPMENT_DIRECTORIES, *DEVELOPMENT_FILES):
        if (installed / forbidden).exists():
            raise RuntimeError(f"Development-only path present in installed package: {forbidden}")

    source = json.loads((installed / "resources/uxor/index.json").read_text())["source"]
    expected_inputs = source["inputs_sha256"]
    uxor = [php, "vendor/bin/uxor"]

    # Verify all CLI commands on the installed package.
    catalog = json.loads(execute([*uxor, "catalog", "--query=kbd", "--format=json"], consumer, capture=True).stdout)
    if catalog.get("status") != "completed" or not any(item["name"] == "kbd" for item in catalog["data"]["items"]):
        raise RuntimeError("vendor/bin/uxor catalog did not return the kbd component")
    if catalog.get("reference", {}).get("package") != PACKAGE_NAME:
        raise RuntimeError(f"vendor/bin/uxor catalog reference package does not match {PACKAGE_NAME}")
    if catalog.get("reference", {}).get("uxor", {}).get("inputs_sha256") != expected_inputs:
        raise RuntimeError("vendor/bin/uxor catalog inputs_sha256 does not match the bundled index")

    component = json.loads(execute([*uxor, "component", "modal", "--format=json"], consumer, capture=True).stdout)
    if component.get("status") != "completed" or component["data"].get("reference_uri") != "uxor://reference/modal/README.md":
        raise RuntimeError("vendor/bin/uxor component modal did not return the expected reference URI")

    reference = json.loads(execute([*uxor, "reference", "INSTALL.md", "--limit=512", "--format=json"], consumer, capture=True).stdout)
    if reference.get("status") != "completed" or not reference["data"].get("content"):
        raise RuntimeError("vendor/bin/uxor reference INSTALL.md failed")

    workflow = json.loads(execute([*uxor, "workflow", "customer-management", "--limit=64", "--format=json"], consumer, capture=True).stdout)
    if workflow.get("status") != "completed" or not workflow["data"].get("truncated") or workflow["data"].get("next_offset") != 64:
        raise RuntimeError("vendor/bin/uxor workflow customer-management did not paginate cleanly")

    inspect = json.loads(execute([*uxor, "inspect", "--project-root=.", "--format=json"], consumer, capture=True).stdout)
    if (
        inspect.get("status") != "completed"
        or inspect["data"].get("root") != str(consumer.resolve())
        or inspect["data"]["packages"][PACKAGE_NAME]["declared_in"] != "require-dev"
    ):
        raise RuntimeError("vendor/bin/uxor inspect did not report the consumer project accurately")

    if not (consumer / "vendor/minspec/symple").is_dir():
        raise RuntimeError(f"{PACKAGE_NAME} did not bring in bundled minspec/symple dev tooling")
    check_initial_setup(consumer, php, automatic=False)

    doctor_run = execute([*uxor, "doctor", "--project-root=.", "--component=modal", "--format=json"], consumer, capture=True, allowed=(2,))
    doctor = json.loads(doctor_run.stdout)
    if doctor.get("status") != "incomplete" or doctor["data"].get("selected_component") != "modal":
        raise RuntimeError("vendor/bin/uxor doctor --component=modal did not report structured findings")

    # Consumer-boundary regressions: completed customized Button emits zero ux:install commands and preserves sentinel;
    # unrelated app-owned editor_controller.js triggers no false selection or deletion advice.
    (consumer / "templates/components").mkdir(parents=True, exist_ok=True)
    (consumer / "src/UXor/Attributes").mkdir(parents=True, exist_ok=True)
    button_tpl = consumer / "templates/components/Button.html.twig"
    button_sentinel = "<button><!-- custom-consumer-sentinel --></button>\n"
    button_tpl.write_text(button_sentinel)
    (consumer / "src/UXor/Attributes/SafeAttributesExtension.php").write_text("<?php\n")
    plan_completed = json.loads(execute([*uxor, "plan", "button", "--project-root=.", "--format=json"], consumer, capture=True).stdout)
    if plan_completed.get("status") != "completed":
        raise RuntimeError(f"vendor/bin/uxor plan button failed: {plan_completed}")
    if any("ux:install" in cmd for cmd in plan_completed["data"].get("commands", [])):
        raise RuntimeError(f"Completed Button plan reissued ux:install: {plan_completed['data']['commands']}")
    if button_tpl.read_text() != button_sentinel:
        raise RuntimeError("Button template sentinel changed during read-only plan")

    app_editor = consumer / "assets/controllers/editor_controller.js"
    app_editor.write_text("import { Controller } from '@hotwired/stimulus';\nexport default class extends Controller {}\n")
    batch_doctor_run = execute([*uxor, "doctor", "--project-root=.", "--all-installed", "--format=json"], consumer, capture=True, allowed=(0, 2))
    batch_doctor = json.loads(batch_doctor_run.stdout)
    if "editor" in batch_doctor["data"].get("detected_components", []):
        raise RuntimeError("Unrelated app-owned editor_controller.js falsely selected UXor editor")
    for finding in batch_doctor["data"].get("findings", []):
        if finding.get("subject") == "assets/controllers/editor_controller.js" and finding.get("status") == "fail":
            raise RuntimeError(f"Doctor advised removing unrelated app-owned controller: {finding}")
    app_editor.unlink()

    # Follow the manual path only after checking that the opt-out left the consumer untouched.
    mate = [php, "vendor/bin/mate"]
    execute([*mate, "init", "--no-interaction"], consumer, capture=True)
    execute([*composer_command(), "dump-autoload", "--no-interaction"], consumer, capture=True)
    execute([*mate, "discover", "--no-interaction"], consumer, capture=True)
    execute([*composer_command(), "update", "--lock", "--no-interaction", "--no-progress"], consumer, capture=True)
    execute([*uxor, "mate", "--version"], consumer, capture=True)

    extensions_output = execute([*mate, "debug:extensions"], consumer, capture=True).stdout
    if PACKAGE_NAME not in extensions_output:
        raise RuntimeError(f"vendor/bin/mate debug:extensions did not list {PACKAGE_NAME}:\n{extensions_output}")

    check_mate_skills(consumer, mate)

    tools_payload = json.loads(execute([*mate, "tools:list", "--format=json"], consumer, capture=True).stdout)
    owned_tools = sorted(
        name for name, tool in tools_payload.get("tools", {}).items() if tool.get("extension") == PACKAGE_NAME
    )
    if owned_tools != sorted(MATE_TOOLS):
        raise RuntimeError(f"Mate discovered UXor tools {owned_tools}; expected {sorted(MATE_TOOLS)}")
    for tool_name in MATE_TOOLS:
        schema = json.loads(execute([*mate, "tools:inspect", tool_name, "--format=json"], consumer, capture=True).stdout)
        if schema.get("name") != tool_name or not isinstance(schema.get("input_schema"), dict):
            raise RuntimeError(f"Mate tools:inspect failed for {tool_name}")

    static_args = ["doctor", "--project-root=.", "--component=modal", "--static-only", "--format=json"]
    static = json.loads(execute([*uxor, *static_args], consumer, capture=True, allowed=(2,)).stdout)
    mate_static = operation_result(
        execute([*mate, "tools:call", "uxor_doctor", '--json={"component":"modal","staticOnly":true}', "--format=json"], consumer, capture=True).stdout,
        "doctor",
    )
    if (not mate_static or mate_static["data"] != static["data"] or static["data"]["static_status"] != "fail"
            or static["data"]["runtime_pending"] != ["modal"]):
        raise RuntimeError("Packaged CLI and Mate must agree on missing modal wiring and pending runtime checks")

    mate_catalog = operation_result(
        execute([*mate, "tools:call", "uxor_catalog", "--query=kbd", "--limit=1", "--format=json"], consumer, capture=True).stdout,
        "catalog",
    )
    if (
        mate_catalog is None
        or mate_catalog.get("status") != "completed"
        or not any(item["name"] == "kbd" for item in mate_catalog["data"]["items"])
        or mate_catalog.get("reference", {}).get("uxor", {}).get("inputs_sha256") != expected_inputs
    ):
        raise RuntimeError("Mate tools:call uxor_catalog did not return the expected bundled kbd entry")

    for command, operation in (
        (["tools:call", "uxor_component", "--name=kbd"], "component"),
        (["tools:call", "uxor_reference", "--path=INSTALL.md"], "reference"),
        (["resources:read", "uxor://catalog"], "catalog"),
        (["resources:read", "uxor://reference/kbd/README.md"], "reference"),
    ):
        response = execute([*mate, *command, "--format=json"], consumer, capture=True)
        result = operation_result(response.stdout, operation)
        if result is None or result.get("status") != "completed":
            raise RuntimeError(f"Mate {command[1]} did not wrap its result as untrusted data")

    mate_project = operation_result(
        execute([*mate, "tools:call", "uxor_project", "--format=json"], consumer, capture=True).stdout,
        "inspect",
    )
    if mate_project is None or mate_project.get("status") != "completed" or mate_project["data"].get("root") != str(consumer.resolve()):
        raise RuntimeError("Mate tools:call uxor_project did not inspect the consumer project root")

    # With no application pin, the bundled snapshot and the default planner must agree.
    plan = json.loads(execute([*uxor, "plan", "kbd", "--format=json"], consumer, capture=True).stdout)
    mate_plan = operation_result(
        execute([*mate, "tools:call", "uxor_plan", "--recipes=kbd", "--format=json"], consumer, capture=True).stdout,
        "plan",
    )
    install = operation_result(
        execute([*mate, "resources:read", "uxor://reference/INSTALL.md", "--format=json"], consumer, capture=True).stdout,
        "reference",
    )
    for result in (inspect, mate_project, catalog, mate_catalog, plan, mate_plan, reference, install):
        if result is None or result.get("status") != "completed" or result["reference"]["uxor"] != source:
            raise RuntimeError("CLI and Mate must report the installed UXor reference source")
    repository = inspect["data"]["config"]["kit_source"]
    if source["repository"] != repository or inspect["data"]["config"]["kit_ref"] is not None:
        raise RuntimeError("The bundled kit must match the default repository of an unpinned consumer")
    command = f"php bin/console ux:install kbd --kit={repository}:{source['ref']}"
    for listing, planned in ((catalog, plan), (mate_catalog, mate_plan)):
        kbd = next(item for item in listing["data"]["items"] if item["name"] == "kbd")
        if kbd["install_command"] != command or command not in planned["data"]["commands"]:
            raise RuntimeError(f"Expected both catalog and plan to recommend {command}")
    if not install["data"]["content"].startswith(reference["data"]["content"]):
        raise RuntimeError("Mate and CLI returned different installation guides")

    mate_ref = operation_result(
        execute([*mate, "resources:read", "uxor://reference/FOR-AGENTS.md", "--format=json"], consumer, capture=True).stdout,
        "reference",
    )
    if mate_ref is None or mate_ref.get("status") != "completed" or not mate_ref.get("data", {}).get("content"):
        raise RuntimeError("Mate resources:read uxor://reference/FOR-AGENTS.md failed")

    check_snapshot_reinstall(consumer, installed, uxor, source)

    # Verify --no-dev install omits the dev-only companion and bundled symple packages from vendor/.
    execute([*composer_command(), "install", "--no-dev", "--no-interaction", "--no-progress"], consumer)
    if installed.exists():
        raise RuntimeError(f"{PACKAGE_NAME} remained installed after composer install --no-dev")
    if (consumer / "vendor/minspec/symple").exists():
        raise RuntimeError("minspec/symple remained installed after composer install --no-dev")

    print(
        f"Consumer verified: {PACKAGE_NAME} ({version}) installed cleanly from dist tarball; "
        f"all CLI commands, {len(MATE_TOOLS)} Mate tools, {len(SKILL_NAMES)} skills, and --no-dev removal passed.",
        flush=True,
    )


def check_snapshot_reinstall(consumer: Path, installed: Path, uxor: list[str], source: dict) -> None:
    """Exercise the shipped importer with a local fixture and a real package reinstall."""
    bundle = installed / "resources/uxor"
    files = {path.relative_to(bundle).as_posix(): path.read_text() for path in bundle.rglob("*") if path.is_file()}
    artifact = consumer.parent / "test.snapshot.json"
    artifact.write_text(json.dumps({"format": 1, "commit": "a" * 40, "files": files}))
    digest = hashlib.sha256(artifact.read_bytes()).hexdigest()
    manifest = consumer / "composer.json"
    original = manifest.read_bytes()
    config = json.loads(original)
    config.setdefault("extra", {})["uxor"] = {"kit-ref": source["ref"], "snapshot-sha256": digest}
    manifest.write_text(json.dumps(config))
    try:
        imported = json.loads(execute([*uxor, "snapshot:import", str(artifact), "--format=json"], consumer, capture=True).stdout)
        if imported["changes"] != [f".uxor/references/{digest}.json"]:
            raise RuntimeError("Snapshot import did not report the expected cache file")
        artifact.unlink()
        execute([*composer_command(), "reinstall", PACKAGE_NAME, "--no-interaction", "--no-progress"], consumer)
        plan = json.loads(execute([*uxor, "plan", "kbd", "--format=json"], consumer, capture=True).stdout)
        if plan["reference"]["snapshot"]["sha256"] != digest or not plan["data"]["kit"]["metadata_matches"]:
            raise RuntimeError("The reinstalled package did not read the pinned application snapshot")
    finally:
        manifest.write_bytes(original)


def check_mate_skills(consumer: Path, mate: list[str]) -> None:
    """Check both installed mirrors and the lifecycle of a consumer override."""
    execute([*mate, "skills:validate"], consumer, capture=True)
    skills_payload = json.loads(execute([*mate, "skills:list", "--format=json"], consumer, capture=True).stdout)
    listed_skills = sorted(
        (skill["original_name"], skill["installed_name"], skill["mode"])
        for skill in skills_payload.get("skills", [])
        if skill.get("package") == PACKAGE_NAME
    )
    expected = sorted((name, f"mate-{name}", "managed") for name in SKILL_NAMES)
    if listed_skills != expected:
        raise RuntimeError(f"Mate skills:list reported {listed_skills}; expected {expected}")

    # Read the generated files with the consumer's YAML parser as well as Mate.
    check_headers = [mate[0], str(ROOT / "tools/check-skill-headers.php"), *SKILL_NAMES]
    execute(check_headers, consumer)

    # A project override survives discovery. Handing it back restores the packaged
    # skill in both mirrors and leaves the project's own copy available for review.
    execute([*mate, "skills:override", "uxor-setup"], consumer, capture=True)
    override = consumer / "mate/skills/uxor-setup/SKILL.md"
    note = "Project-specific setup instructions."
    customized = override.read_text() + f"\n{note}\n"
    override.write_text(customized)
    execute([*mate, "discover", "--no-interaction"], consumer, capture=True)
    mirrors = [consumer / root / "skills/mate-uxor-setup/SKILL.md" for root in (".agents", ".claude")]
    if override.read_text() != customized or not all(note in path.read_text() for path in mirrors):
        raise RuntimeError("Mate discovery did not preserve the project's setup override")
    execute([*mate, "skills:reset", "uxor-setup"], consumer, capture=True)
    if override.read_text() != customized or any(note in path.read_text() for path in mirrors):
        raise RuntimeError("Mate reset did not retire the setup override while preserving the project copy")
    execute(check_headers, consumer)
    execute([*mate, "skills:validate"], consumer, capture=True)


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        "--consumer",
        action="store_true",
        help="Test the archive with CLI and Mate, then verify a clean Symfony production install",
    )
    parser.add_argument(
        "--print-target",
        action="store_true",
        help="Resolve and print the candidate's Composer version for a reproducible run",
    )
    parser.add_argument(
        "--target-version",
        metavar="VERSION",
        help="Use an explicit release number or replay a resolved candidate identity (X.Y.Z or dev-candidate)",
    )
    parser.add_argument(
        "--revision",
        metavar="SHA",
        help="Archive this full Git commit SHA (40-char SHA-1 or 64-char SHA-256; defaults to HEAD)",
    )
    arguments = parser.parse_args(argv)
    if arguments.target_version is not None and not (arguments.consumer or arguments.print_target):
        parser.error("--target-version requires --consumer or --print-target")
    if arguments.revision is not None and not re.fullmatch(COMMIT_SHA, arguments.revision):
        parser.error("--revision requires a full 40-character SHA-1 or 64-character SHA-256 Git commit SHA")

    revision = execute(
        ["git", "rev-parse", "--verify", (arguments.revision or "HEAD") + "^{commit}"],
        ROOT,
        capture=True,
    ).stdout.strip()

    target = "dev-candidate"
    if arguments.consumer or arguments.print_target:
        changelog = execute(["git", "show", f"{revision}:CHANGELOG.md"], ROOT, capture=True).stdout
        target = release_target(changelog, revision, arguments.target_version)
        if arguments.print_target:
            print(target)
            return 0
        print(f"Testing {PACKAGE_NAME} {target} from commit {revision}.", flush=True)

    temporary = Path(tempfile.mkdtemp(prefix="uxor-companion-package-"))
    try:
        archive = temporary / "uxor-companion.tar"
        execute(["git", "archive", "--format=tar", f"--output={archive}", revision], ROOT)
        count = check_archive(archive, revision)
        print(f"Package archive verified for {PACKAGE_NAME}: {count} regular files; development files excluded.", flush=True)
        if arguments.consumer:
            requirements, command = consumer_setup(revision)
            check_consumer(archive, temporary, target, requirements["require-dev"])
            discard_passed_scenario(temporary / "consumer")
            check_flex_install(archive, temporary, target, requirements, command)
    except BaseException:
        print(f"Failed package check retained for inspection: {temporary}", file=sys.stderr)
        raise
    else:
        shutil.rmtree(temporary)
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (OSError, RuntimeError, subprocess.CalledProcessError, tarfile.TarError) as error:
        print(f"Package check failed: {error}", file=sys.stderr)
        sys.exit(1)
