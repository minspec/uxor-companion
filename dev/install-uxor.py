#!/usr/bin/env python3
"""Install the workflow's components from xormania/uxor through Symfony UX Toolkit, then build assets.

By default, clones the pinned kit ref from resources/uxor/index.json (e.g. 0.3.7) and exports it with
`git archive` as a local Toolkit kit (`uxor-candidate`). Supply `--kit-source <path>` or set
`UXOR_KIT_SOURCE` to export from a local xormania/uxor Git checkout without network cloning.
"""
from __future__ import annotations

import argparse
import hashlib
import io
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import tarfile
import tempfile


ROOT = Path(__file__).resolve().parents[1]
APP = Path(__file__).resolve().parent / 'app'
INDEX = ROOT / 'resources/uxor/index.json'
KIT_NAME = 'uxor-candidate'
KITS = APP / 'vendor/symfony/ux-toolkit/kits'
RECIPES = json.loads(Path(__file__).with_name('workflow-recipes.json').read_text(encoding='utf-8'))
MARKER = APP / 'var/workflow-uxor.json'
SAFE_REF = re.compile(r'^[A-Za-z0-9][A-Za-z0-9._/-]{0,127}$')
DEFAULT_REPOSITORY = 'https://github.com/xormania/uxor'


def ensure_secret() -> None:
    """Create a private local APP_SECRET when app/.env.local is absent."""
    destination = APP / '.env.local'
    try:
        descriptor = os.open(destination, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    except FileExistsError:
        return
    with os.fdopen(descriptor, 'w', encoding='utf-8') as output:
        output.write('APP_SECRET=' + secrets.token_hex(32) + '\n')


def console(*arguments: str) -> None:
    subprocess.run([os.environ.get('PHP_BIN', 'php'), 'bin/console', *arguments, '--no-interaction'], cwd=APP, check=True)


def validate_ref(ref: str) -> str:
    if not SAFE_REF.fullmatch(ref) or '..' in ref:
        raise SystemExit(f'Invalid kit Git ref: {ref!r}')
    return ref


def read_pinned_source() -> tuple[str, str]:
    index = json.loads(INDEX.read_text(encoding='utf-8'))
    source = index.get('source', {})
    repository = str(source.get('repository') or DEFAULT_REPOSITORY).rstrip('/')
    ref = validate_ref(str(source.get('ref') or ''))
    return repository, ref


def resolve_local_revision(kit_repo: Path, ref: str, *, explicit_ref: bool) -> str:
    if not kit_repo.is_dir():
        raise SystemExit(f'Kit source directory does not exist: {kit_repo}')
    result = subprocess.run(
        ['git', '-C', str(kit_repo), 'rev-parse', '--verify', '--quiet', '--end-of-options', f'{ref}^{{commit}}'],
        text=True,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        check=False,
    )
    if result.returncode == 0:
        return result.stdout.strip()
    if explicit_ref:
        raise SystemExit(f'Ref {ref!r} not found in local kit source {kit_repo}.')
    head = subprocess.run(
        ['git', '-C', str(kit_repo), 'rev-parse', '--verify', 'HEAD^{commit}'],
        text=True,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        check=False,
    )
    if head.returncode != 0:
        raise SystemExit(f'Local kit source is not a valid Git repository: {kit_repo}')
    return head.stdout.strip()


def extract_archive(kit_repo: Path, revision: str) -> None:
    """Write the kit archive as the local kit the Toolkit reads from its own kits directory."""
    if not KITS.is_dir():
        raise SystemExit('symfony/ux-toolkit is not installed in dev/app; run composer install in dev/app first.')
    kit = KITS / KIT_NAME
    shutil.rmtree(kit, ignore_errors=True)
    archive = subprocess.run(
        ['git', '-C', str(kit_repo), 'archive', '--format=tar', revision],
        check=True,
        stdout=subprocess.PIPE,
    ).stdout
    with tarfile.open(fileobj=io.BytesIO(archive), mode='r:') as exported:
        exported.extractall(kit, filter='data')
    if not (kit / 'manifest.json').is_file():
        raise SystemExit('The exported kit archive has no manifest.json.')


def export_kit(repository: str, ref: str, kit_source: str | None, *, explicit_ref: bool) -> str:
    if kit_source:
        kit_repo = Path(kit_source).resolve()
        revision = resolve_local_revision(kit_repo, ref, explicit_ref=explicit_ref)
        extract_archive(kit_repo, revision)
        return revision

    clone_url = repository if repository.endswith('.git') else repository + '.git'
    with tempfile.TemporaryDirectory(prefix='uxor-kit-') as tmp:
        clone_dir = Path(tmp) / 'uxor'
        subprocess.run(
            ['git', '-c', 'core.hooksPath=/dev/null', 'clone', '--quiet', '--depth', '1', '--branch', ref, '--', clone_url, str(clone_dir)],
            check=True,
        )
        revision = subprocess.run(
            ['git', '-C', str(clone_dir), 'rev-parse', 'HEAD'],
            check=True,
            text=True,
            stdout=subprocess.PIPE,
        ).stdout.strip()
        extract_archive(clone_dir, revision)
        return revision


def installed_files() -> dict[str, str]:
    paths = [
        *APP.glob('src/UXor/**/*'),
        *APP.glob('templates/components/**/*'),
        *APP.glob('templates/form/**/*'),
        *APP.glob('assets/lib/**/*'),
        *APP.glob('assets/controllers/*'),
        APP / 'assets/styles/uxor.css',
    ]
    return {
        str(path.relative_to(APP)): hashlib.sha256(path.read_bytes()).hexdigest()
        for path in sorted(paths)
        if path.is_file() and path.name not in {'counter_controller.js', 'customer_saved_controller.js'}
    }


def main(argv: list[str] | None = None) -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument(
        '--kit-source',
        default=os.environ.get('UXOR_KIT_SOURCE'),
        help='Optional local xormania/uxor Git checkout path (defaults to UXOR_KIT_SOURCE env var or cloning GitHub)',
    )
    parser.add_argument(
        '--ref',
        help='Optional kit Git ref to export (defaults to source.ref in resources/uxor/index.json)',
    )
    args = parser.parse_args(argv)

    repository, pinned_ref = read_pinned_source()
    ref = validate_ref(args.ref) if args.ref else pinned_ref
    explicit_ref = args.ref is not None

    ensure_secret()

    if MARKER.exists():
        recorded = json.loads(MARKER.read_text(encoding='utf-8'))
        expected_base = {'repository': repository, 'ref': ref, 'recipes': RECIPES}
        if args.kit_source:
            expected_base['revision'] = resolve_local_revision(Path(args.kit_source).resolve(), ref, explicit_ref=explicit_ref)
        if any(recorded.get(key) != value for key, value in expected_base.items()):
            raise SystemExit(
                'The workflow components were installed from another kit ref, commit, or recipe list. Inspect the '
                'application-owned files; to reinstall, remove them and ' + str(MARKER.relative_to(APP)) + '. No files changed.'
            )
        if recorded.get('files') != installed_files():
            raise SystemExit('Installed fixture components are missing or customized. Inspect the changes before reinstalling.')
        expected = {
            'repository': recorded['repository'],
            'ref': recorded['ref'],
            'revision': recorded['revision'],
            'recipes': recorded['recipes'],
        }
        print(f'Existing workflow installation from {ref} ({recorded["revision"][:12]}) verified; no component files overwritten.')
    else:
        if installed_files():
            raise SystemExit('Existing component files have no workflow receipt. Inspect them before installing; no files changed.')
        revision = export_kit(repository, ref, args.kit_source, explicit_ref=explicit_ref)
        expected = {'repository': repository, 'ref': ref, 'revision': revision, 'recipes': RECIPES}
        # No force: an existing application's files must never be silently replaced.
        for recipe in RECIPES:
            console('ux:install', recipe, '--kit=' + KIT_NAME)
        MARKER.parent.mkdir(parents=True, exist_ok=True)
        MARKER.write_text(json.dumps(expected | {'files': installed_files()}, indent=2) + '\n', encoding='utf-8')

    console('cache:clear')
    console('importmap:install')
    console('ux:icons:lock')
    console('tailwind:build', '--minify')
    console('cache:clear')
    print(json.dumps({'status': 'ready', 'components': expected, 'application': str(APP)}))


if __name__ == '__main__':
    main()
