import { test, expect } from '@playwright/test';
import { diagnoseUxor } from '../app/vendor/minspec/uxor-companion/resources/browser/diagnostics.mjs';

test('inspects the real customer list and modal after a validation response', async ({ page }, testInfo) => {
    async function capture(name) {
        const report = await diagnoseUxor(page);
        await testInfo.attach(name, { body: JSON.stringify(report), contentType: 'application/json' });
        return report;
    }

    await page.goto('/customers');
    await expect(page.getByRole('table', { name: 'Customers' })).toBeVisible();
    const list = await capture('uxor-list.json');
    expect(list.status).toBe('pass');
    expect(list.checks.map(row => row.check)).toEqual(['table_frame', 'table_name', 'toast_region']);

    // Wait for the frame's autofocus to finish before typing.
    const loaded = page.evaluate(() => new Promise(resolve => {
        document.getElementById('customer-editor').addEventListener('turbo:frame-load', () => resolve(), { once: true });
    }));
    await page.getByRole('link', { name: 'Edit Ada Lovelace' }).click();
    await loaded;
    const dialog = page.getByRole('dialog', { name: 'Edit customer' });
    const email = dialog.getByRole('textbox', { name: 'Email' });
    await email.fill('invalid');
    const response = page.waitForResponse(r => r.request().method() === 'POST' && r.url().endsWith('/customers/1/edit'));
    await dialog.getByRole('button', { name: 'Save customer' }).click();
    expect((await response).status()).toBe(422);
    await expect(email).toHaveAttribute('aria-invalid', 'true');
    await expect(email).toBeFocused();

    const report = await capture('uxor-422.json');
    expect(report.status).toBe('pass');
    expect(report.checks.map(row => row.check)).toEqual(expect.arrayContaining(['modal_name', 'modal_focus', 'field_error']));
    expect(report.checks.every(row => row.suggested_action === null)).toBe(true);
    await expect(email).toBeFocused();
    await expect(email).toHaveValue('invalid');

    await email.evaluate(node => node.removeAttribute('aria-describedby'));
    expect((await capture('uxor-broken-error-link.json')).checks).toContainEqual(expect.objectContaining({ check: 'field_error', status: 'fail' }));
});

test('reports broken wiring without exposing page data or changing the document', async ({ page }) => {
    await page.setContent(`
        <turbo-frame id="private-table" data-controller="extra uxor-data-table"><table></table></turbo-frame>
        <div id="private-table"></div>
        <dialog open data-uxor-modal-target="modal" aria-labelledby="private-title">
            <input id="private-email" aria-invalid="true" aria-describedby="private-email_help" value="private-data">
            <span id="private-email_help">private-help</span><span id="private-email_error">private-error</span>
        </dialog>
        <section id="toasts" data-turbo-permanent aria-label="private-notifications"></section>
        <div data-controller="uxor-tabs">
            <button data-uxor-tabs-target="trigger" aria-selected="true" id="private-tab" aria-controls="missing"></button>
            <div data-uxor-tabs-target="tab" data-state="active" aria-labelledby="private-tab"></div>
        </div>`);
    const before = await page.content();
    const report = await diagnoseUxor(page);
    expect(report.status).toBe('fail');
    expect(report.checks.filter(row => row.status === 'fail').map(row => row.check)).toEqual([
        'table_frame', 'modal_name', 'modal_focus', 'field_error', 'toast_region', 'tab_state',
    ]);
    expect(report.checks.every(row => row.suggested_action)).toBe(true);
    expect(JSON.stringify(report)).not.toContain('private-');
    expect(await page.content()).toBe(before);
});

test('accepts valid nested tabs, standalone toasts and help plus error references', async ({ page }) => {
    await page.setContent(`
        <div data-controller="uxor-tabs">
            <button data-uxor-tabs-target="trigger" id="one" aria-controls="panel" aria-selected="true"></button>
            <div data-uxor-tabs-target="tab" id="panel" data-state="active" aria-labelledby="one">
                <div data-controller="uxor-tabs">
                    <button data-uxor-tabs-target="trigger" aria-selected="true"></button>
                    <button data-uxor-tabs-target="trigger" tabindex="-1" aria-selected="false"></button>
                </div>
            </div>
        </div>
        <div data-controller="uxor-toast">Standalone</div>
        <input id="name" aria-invalid="true" aria-describedby="name_help name_error">
        <p id="name_help">Help</p><p id="name_error">Required</p>`);
    const report = await diagnoseUxor(page);
    expect(report.status).toBe('pass');
    expect(report.checks.map(row => row.check)).toEqual(['field_error', 'tab_state']);
    expect(report.checks.find(row => row.check === 'tab_state').evidence.examined).toBe(2);
});

test('requests review for stacked dialogs and ambiguous validation descriptions', async ({ page }) => {
    await page.setContent(`
        <dialog data-uxor-modal-target="modal" aria-label="Edit">
            <input aria-invalid="true" aria-describedby="description">
            <span id="description">Field information</span>
        </dialog>
        <dialog data-uxor-modal-target="modal" aria-label="Confirm"><button>Cancel</button></dialog>`);
    await page.locator('dialog').evaluateAll(nodes => nodes.forEach(node => node.showModal()));
    const report = await diagnoseUxor(page);
    expect(report.status).toBe('incomplete');
    expect(report.checks.filter(row => row.status === 'unknown').map(row => row.check)).toEqual(['modal_focus', 'field_error']);
    await expect(page.getByRole('button', { name: 'Cancel' })).toBeFocused();
});

test('distinguishes no evidence, empty results and optional labels, aggregating repeated checks', async ({ page }) => {
    await page.setContent('<table></table><dialog open></dialog><input aria-invalid="true">');
    expect(await diagnoseUxor(page)).toEqual({ status: 'incomplete', checks: [] });
    await page.setContent('<turbo-frame data-controller="uxor-data-table" id="orders">No results</turbo-frame>');
    expect((await diagnoseUxor(page)).checks.map(row => row.check)).toEqual(['table_frame']);
    await page.setContent('<div data-controller="uxor-data-table-live"><table></table></div>'.repeat(120));
    const report = await diagnoseUxor(page);
    expect(report.status).toBe('incomplete');
    expect(report.checks).toHaveLength(1);
    expect(report.checks[0]).toMatchObject({
        check: 'table_name', status: 'unknown', evidence: { examined: 120, failed: 0, unknown: 120 },
    });
});
