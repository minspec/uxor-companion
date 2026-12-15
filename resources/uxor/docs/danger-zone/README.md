# Danger Zone

A destructive-action card pairing a danger-bordered warning, a native `<dialog>` confirmation prompt, a CSRF-protected POST form, and explicit disabled-state explanations.

```twig {"preview":true}
<div class="w-full max-w-xl">
    <twig:DangerZone
        id="delete-project"
        actionTitle="Delete project"
        actionDescription="Permanently delete Atlas API, its environments, and all deployment history."
        actionLabel="Delete project"
        confirmTitle="Delete Atlas API?"
        confirmDescription="All environments, secrets, and logs for Atlas API will be permanently erased."
        confirmLabel="Delete project"
        action="#"
        token="preview-only"
    />
</div>
```

## Installation

```bash
php bin/console ux:install danger-zone --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`, `card`, `confirm-dialog`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Supply a server-generated `action` route and a CSRF `token` (submitted in the `tokenName` hidden field, which defaults to `'_token'`). Clicking the danger button opens `ConfirmDialog`; its submit button uses `confirmLabel` and submits the native POST form. Setting `method` (such as `DELETE`) emits a hidden `_method` input, which requires Symfony's `framework.http_method_override: true` setting. Use the optional `content` block to add extra destructive-action rows or notes below the primary action.

```twig
<twig:DangerZone
    id="delete-workspace"
    actionTitle="Delete workspace"
    actionDescription="This removes all projects, members, and billing history."
    actionLabel="Delete workspace"
    confirmTitle="Delete workspace?"
    confirmDescription="This action cannot be undone."
    confirmLabel="Delete workspace"
    :action="path('app_workspace_delete', {id: workspace.id})"
    :token="csrf_token('delete-workspace-' ~ workspace.id)"
    method="DELETE"
/>
```

`action` accepts relative same-origin paths only (such as `path(...)`; external, scheme-relative, and backslash URLs are rejected). When `action` is missing or rejected, when `token` is empty, or when `disabled` is `true`, no form or token renders; the button stays disabled and references `disabledReason` through `aria-describedby`.

## Examples

### Unavailable action

Use `:disabled="true"` with `disabledReason` when policy blocks deletion (for example when active subscriptions or other owners must be removed first).

```twig {"preview":true}
<div class="w-full max-w-xl">
    <twig:DangerZone
        id="delete-blocked"
        actionTitle="Delete organization"
        actionDescription="Cancel all plans and remove all repositories before deleting."
        actionLabel="Delete organization"
        :disabled="true"
        disabledReason="Transfer organization ownership or cancel the active subscription first."
    />
</div>
```

## API Reference

### `<twig:DangerZone>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _generated_ | Unique id prefix for the confirmation dialog and disabled-reason description. |
| `title` | `string` | `'Danger zone'` | Card heading rendered as an `h2`. |
| `description` | `string` | `'Irreversible and destructive actions.'` | Short explanation below the card heading. |
| `actionTitle` | `string` | `'Delete this resource'` | Label of the destructive action row. |
| `actionDescription` | `string` | `'Once deleted, this data cannot be recovered.'` | Explanation of what the destructive action removes. |
| `actionLabel` | `string` | `'Delete'` | Label of the button that opens the confirmation dialog. |
| `confirmTitle` | `string` | `'Confirm deletion'` | Heading inside the confirmation dialog. |
| `confirmDescription` | `string` | `'This action cannot be undone. Are you sure you want to proceed?'` | Warning text inside the confirmation dialog. |
| `confirmLabel` | `string` | `'Delete permanently'` | Submit button label inside the confirmation dialog. |
| `cancelLabel` | `string` | `'Cancel'` | Cancel button label inside the confirmation dialog. |
| `action` | `string\|null` | `null` | Same-origin POST route for the destructive action (relative path only, e.g. `path(...)`). Absent or unsafe values omit the form and token and disable the action. |
| `token` | `string\|null` | `null` | CSRF token submitted with the destructive POST form; omitting it disables the action. |
| `tokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in the POST form. |
| `method` | `string\|null` | `null` | Optional HTTP method override submitted as a hidden `_method` input (for example `DELETE`). |
| `disabled` | `boolean` | `false` | Disables the action and explains why via `disabledReason` without rendering a form or token. |
| `disabledReason` | `string` | `'This action is currently unavailable.'` | Explanation associated with the disabled button via `aria-describedby`. |

| Block | Description |
| --- | --- |
| `content` | Optional extra destructive-action rows or notes rendered inside the card below the primary action. |
