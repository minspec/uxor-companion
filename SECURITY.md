# Security policy

## Supported versions

| Version | Supported |
| --- | --- |
| 0.2.x | yes |
| < 0.2 | no |

## Reporting a vulnerability

Report vulnerabilities privately through GitHub: **Security** › **Report a vulnerability**
(<https://github.com/minspec/uxor-companion/security/advisories/new>). Do not open a public issue.

Name the affected `minspec/uxor-companion` version, command or Mate tool, relevant input, and observed behavior.
Include a minimal reproduction when possible; omit credentials and private application data.

## Security boundaries

- `minspec/uxor-companion` is a `require-dev` Composer package. `uxor inspect` and `uxor doctor` perform read-only
  static file inspection without booting application PHP or executing `importmap.php`.
- `ReferenceBundle` enforces SHA-256 checksums on every indexed reference document and rejects path
  traversal and symlinks escaping the shipped bundle directory.
- `Config` and `ProjectPath` restrict configured paths under `extra.uxor` to project-relative paths inside
  the selected application root without following symbolic links.
- Repository tests, `dev/`, `website/`, scripts, docs, and maintainer tools are excluded from exported Composer archives via
  `.gitattributes` and verified by `tools/check-package.py`.
- Report workflow, archive, or release-automation vulnerabilities through the same private channel.
