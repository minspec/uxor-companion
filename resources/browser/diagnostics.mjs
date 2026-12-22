// Keep the report independent of page content. Only aggregate counts cross the page boundary.
const checks = {
    table_frame: ['data-table', 'Give each DataTable Turbo Frame a unique, nonempty id.'],
    table_name: ['data-table', 'Pass a label to DataTable or verify the customized table name.'],
    modal_name: ['modal', 'Give Modal:Content a Modal:Title and check for duplicate or missing label IDs.'],
    modal_focus: ['modal', 'Check that the modal opens with showModal() and contains focus after rendering. Check stacked dialogs separately.'],
    field_error: ['form-theme', 'Link invalid controls to their error messages. Preserve the error ID alongside any help IDs.'],
    toast_region: ['toast', 'Use a named, polite, permanent ToastRegion with a unique stream target ID.'],
    tab_state: ['tabs', 'Check defaultValue, unique idPrefix, the selected trigger, keyboard tab stop and active panel.'],
};

/**
 * Inspect a settled main document once. Call after the test has observed the expected DOM change.
 * A pass describes just these rendered checks. It cannot establish that an interaction occurred.
 */
export async function diagnoseUxor(page) {
    const counts = await page.evaluate(() => {
        const results = Object.create(null);
        function record(key, passed) {
            const row = results[key] ??= { examined: 0, failed: 0, unknown: 0 };
            row.examined++;
            if (passed === null) row.unknown++;
            else if (!passed) row.failed++;
        }

        // Null marks an ambiguous ID. Never use page-supplied strings as selectors.
        const ids = new Map();
        for (const node of document.querySelectorAll('[id]')) {
            if (node.id) ids.set(node.id, ids.has(node.id) ? null : node);
        }
        const refs = (node, attr) => node.getAttribute(attr)?.trim().split(/\s+/).filter(Boolean) ?? [];
        const hasText = node => Boolean(node?.textContent.trim() || node?.getAttribute('aria-label')?.trim());
        function named(node) {
            const labels = refs(node, 'aria-labelledby');
            if (labels.length) return labels.every(id => ids.get(id)) && labels.some(id => hasText(ids.get(id)));
            return Boolean(node.getAttribute('aria-label')?.trim() || node.title?.trim());
        }

        const frameTable = '[data-controller~="uxor-data-table"]';
        const liveTable = '[data-controller~="uxor-data-table-live"]';
        for (const root of document.querySelectorAll(frameTable + ', ' + liveTable)) {
            if (root.matches(frameTable)) {
                record('table_frame', root.matches('turbo-frame') && ids.get(root.id) === root);
            }
            // Empty results have no table. The label prop is optional, so its absence needs review.
            const table = root.querySelector('table');
            if (table) record('table_name', named(table) || hasText(table.caption) || null);
        }

        const modal = 'dialog[open][data-uxor-modal-target~="modal"]:not([data-closing])';
        const stacked = document.querySelectorAll('dialog:modal').length > 1;
        for (const dialog of document.querySelectorAll(modal)) {
            record('modal_name', named(dialog));
            record('modal_focus', stacked ? null : dialog.matches(':modal') && dialog.contains(document.activeElement));
        }

        // FormField uses <id>_error. A valid <id>_help alone must not mask a missing error.
        for (const field of document.querySelectorAll(':is(input:not([type="hidden"]), textarea, select)[aria-invalid="true"]')) {
            const described = refs(field, 'aria-describedby');
            const errors = refs(field, 'aria-errormessage');
            const errorId = field.id && field.id + '_error';
            const targets = [...described, ...errors];
            const standard = errorId && (ids.has(errorId) || targets.includes(errorId));
            if (!standard && !field.closest(modal)) continue;
            if (!targets.length || !targets.every(id => ids.get(id))) {
                record('field_error', false);
            } else if (errors.length) {
                record('field_error', errors.some(id => hasText(ids.get(id))));
            } else {
                // A nonstandard description might be help or an error. Never guess from the text.
                record('field_error', standard ? described.includes(errorId) && hasText(ids.get(errorId)) : null);
            }
        }

        // Standalone toasts are supported. A custom region is identifiable when it contains a UXor toast.
        const regions = 'section#toasts:is([data-turbo-permanent], [aria-live]), '
            + 'section[data-turbo-permanent]:has([data-controller~="uxor-toast"])';
        for (const region of document.querySelectorAll(regions)) {
            record('toast_region', ids.get(region.id) === region && region.hasAttribute('data-turbo-permanent')
                && region.getAttribute('aria-live') === 'polite' && named(region));
        }

        const tabs = '[data-controller~="uxor-tabs"]';
        for (const group of document.querySelectorAll(tabs)) {
            const owned = selector => [...group.querySelectorAll(selector)].filter(node => node.closest(tabs) === group);
            const triggers = owned('[data-uxor-tabs-target~="trigger"]');
            const panels = owned('[data-uxor-tabs-target~="tab"]');
            const selected = triggers.filter(node => node.getAttribute('aria-selected') === 'true');
            const stops = triggers.filter(node => !node.disabled && node.tabIndex === 0);
            const active = panels.filter(node => node.dataset.state === 'active');
            if (!selected.length && !active.length) {
                record('tab_state', null);
                continue;
            }
            // Tabs also supports lists without panels. Only check the relationship when panels exist.
            const trigger = selected[0];
            record('tab_state', selected.length === 1 && stops.length === 1 && stops[0] === trigger
                && (!panels.length || (active.length === 1 && ids.get(trigger.id) === trigger
                    && ids.get(trigger.getAttribute('aria-controls')) === active[0]
                    && refs(active[0], 'aria-labelledby').includes(trigger.id))));
        }
        return results;
    });

    const findings = [];
    for (const [check, [subject, action]] of Object.entries(checks)) {
        if (!Object.hasOwn(counts, check)) continue;
        const { examined, failed, unknown } = counts[check];
        if (![examined, failed, unknown].every(n => Number.isSafeInteger(n) && n >= 0)
            || !examined || failed + unknown > examined) {
            throw new Error('Invalid browser diagnostic counts.');
        }
        const status = failed ? 'fail' : unknown ? 'unknown' : 'pass';
        findings.push({
            check, subject, status, suggested_action: status === 'pass' ? null : action,
            evidence: { examined, failed, unknown },
        });
    }
    const failed = findings.some(row => row.status === 'fail');
    const incomplete = !findings.length || findings.some(row => row.status === 'unknown');
    return { status: failed ? 'fail' : incomplete ? 'incomplete' : 'pass', checks: findings };
}
