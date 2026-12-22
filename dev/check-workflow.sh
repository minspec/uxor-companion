#!/usr/bin/env bash
set -euo pipefail

dev=$(cd "$(dirname "$0")" && pwd)
app="$dev/app"
php_bin="${PHP_BIN:-php}"
composer_bin="${COMPOSER_BIN:-composer}"

"$composer_bin" install --working-dir="$app" --prefer-dist --no-interaction --no-progress
python3 "$dev/install-uxor.py"

inspect_json=$("$php_bin" "$app/vendor/bin/uxor" inspect --project-root="$app" --format=json)
UXOR_JSON="$inspect_json" python3 - <<'PY'
import json
import os

payload = json.loads(os.environ["UXOR_JSON"])
if payload.get("status") != "completed":
    raise SystemExit(f"uxor inspect failed: {payload}")
files = set(payload.get("data", {}).get("component_evidence", {}).get("files", []))
required = {
    "src/UXor/DataTable/AbstractDataTable.php",
    "assets/controllers/uxor_data_table_controller.js",
    "assets/controllers/uxor_modal_controller.js",
}
missing = sorted(required - files)
if missing:
    raise SystemExit(f"uxor inspect missed installed component files: {missing}")
print(f"Verified uxor inspect: {len(files)} component files sampled.")
PY

check_doctor() {
    local component="${1:-}"
    local -a args=(doctor --project-root="$app" --format=json)
    if [[ -n "$component" ]]; then
        args+=(--component="$component")
    fi

    local output status=0
    output=$("$php_bin" "$app/vendor/bin/uxor" "${args[@]}") || status=$?
    if [[ "$status" -ne 0 && "$status" -ne 2 ]]; then
        printf '%s\n' "$output" >&2
        printf 'uxor doctor exited with unexpected code %d\n' "$status" >&2
        exit 1
    fi

    UXOR_JSON="$output" python3 - "$component" <<'PY'
import json
import os
import sys

component = sys.argv[1]
payload = json.loads(os.environ["UXOR_JSON"])
if payload.get("status") not in {"completed", "incomplete"}:
    raise SystemExit(f"uxor doctor ({component or 'general'}) returned unexpected status: {payload}")
data = payload.get("data", {})
failed = data.get("counts", {}).get("fail", 0)
if failed:
    raise SystemExit(f"uxor doctor ({component or 'general'}) reported {failed} failed check(s): {data.get('findings')}")

findings = {(item["check"], item["subject"]): item["status"] for item in data.get("findings", [])}
for dep in (
    "symfony/twig-bundle",
    "symfony/ux-twig-component",
    "symfony/ux-turbo",
    "symfony/stimulus-bundle",
    "symfony/asset-mapper",
):
    if findings.get(("runtime_dependency", dep)) != "pass":
        raise SystemExit(f"uxor doctor expected pass for runtime_dependency {dep}: {findings}")
for setup in (
    "assets/stimulus_bootstrap.js",
    "assets/controllers.json",
    "assets/styles/workflow.css",
    "bin/console",
):
    if findings.get(("setup_file", setup)) != "pass":
        raise SystemExit(f"uxor doctor expected pass for setup_file {setup}: {findings}")

expected_controllers = {
    "data-table": "assets/controllers/uxor_data_table_controller.js",
    "modal": "assets/controllers/uxor_modal_controller.js",
}
if component in expected_controllers:
    controller_path = expected_controllers[component]
    if findings.get(("component_controller_file", controller_path)) != "pass":
        raise SystemExit(f"uxor doctor expected pass for {component} controller {controller_path}: {findings}")

print(f"Verified uxor doctor ({component or 'general'}): 0 failed checks; static wiring recognized.")
PY
}

check_doctor
check_doctor data-table
check_doctor modal

# A clean installation must pass the static gate while retaining the browser checklist.
"$php_bin" "$app/vendor/bin/uxor" doctor --project-root="$app" --all-installed --static-only --format=json |
    python3 -c '
import json
import sys

result = json.load(sys.stdin)
data = result["data"]
if (data["static_status"] != "pass" or data["findings"] or data["local_differences"]
        or not {"data-table", "modal", "toast", "form-theme", "theme"}.issubset(data["runtime_pending"])):
    raise SystemExit(f"Unexpected static doctor result: {result}")
print(result["summary"])
'

(cd "$dev" && npm run test:workflow)

# With the Toolkit and development package removed, the installed recipe files must still render.
"$composer_bin" install --working-dir="$app" --no-dev --prefer-dist --no-interaction --no-progress
"$php_bin" "$app/bin/console" cache:clear --env=prod --no-debug --no-interaction
"$php_bin" "$dev/check-workflow-runtime.php"
