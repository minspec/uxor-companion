# Confirm Dialog

An accessible native `<dialog>` confirmation prompt with smooth transitions and optional `Turbo.config.forms.confirm` integration to replace `window.confirm()`.

```twig {"preview":true}
<twig:ConfirmDialog
    id="confirm-delete-preview"
    title="Delete project?"
    description="This permanently removes the project and its webhook history. This action cannot be undone."
    confirmLabel="Delete project"
    variant="danger"
>
    <twig:block name="trigger">
        <twig:Button type="button" variant="danger" {{ ...confirm_trigger_attrs }}>Delete project</twig:Button>
    </twig:block>
</twig:ConfirmDialog>
```

## Installation

```bash
php bin/console ux:install confirm-dialog --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`, `dialog`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

### With a CSRF-protected POST form

```twig
<twig:ConfirmDialog
    id="revoke-token-{{ token.id }}"
    title="Revoke API token?"
    description="Requests using this token will fail immediately."
>
    <twig:block name="trigger">
        <twig:Button type="button" variant="outline-danger" size="sm" {{ ...confirm_trigger_attrs }}>Revoke</twig:Button>
    </twig:block>
    <twig:block name="confirm">
        <form method="post" action="{{ path('app_token_revoke', {id: token.id}) }}">
            <input type="hidden" name="_token" value="{{ csrf_token('revoke_token_' ~ token.id) }}">
            <twig:Button type="submit" variant="danger" size="sm">Revoke token</twig:Button>
        </form>
    </twig:block>
</twig:ConfirmDialog>
```

### Replacing `window.confirm()` for `data-turbo-confirm`

Mount one `<twig:ConfirmDialog id="app-confirm" :turbo="true" />` in your base layout. Any Symfony form carrying `data-turbo-confirm="Archive these items?"` opens the styled dialog instead of the browser's native alert box, focusing the Cancel button first and restoring the configured `description` when reopened manually.

### Events

When using the default confirm button or invoking `uxor-confirm-dialog#confirm` / `uxor-confirm-dialog#cancel`, the `uxor-confirm-dialog` controller dispatches Stimulus custom events on its root element before closing:

- `uxor-confirm-dialog:confirm`: dispatched once when the active prompt is confirmed.
- `uxor-confirm-dialog:cancel`: dispatched once when the active prompt is cancelled via the cancel button, `Escape`, or clicking outside the dialog.

Listen to them with a Stimulus action (for example `data-action="uxor-confirm-dialog:confirm->item#delete"`).

## Examples

### Brand confirmation

```twig {"preview":true}
<twig:ConfirmDialog
    id="confirm-publish-preview"
    title="Publish release notes?"
    description="All workspace subscribers will receive an email digest for this release."
    confirmLabel="Publish now"
    variant="brand"
>
    <twig:block name="trigger">
        <twig:Button type="button" variant="brand" {{ ...confirm_trigger_attrs }}>Publish release</twig:Button>
    </twig:block>
</twig:ConfirmDialog>
```

Dialog entrance and exit transitions use the shared `dialog` recipe (`assets/lib/uxor-dialog.js`), installed automatically with `confirm-dialog`.

## API Reference

### `<twig:ConfirmDialog>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _generated_ | Unique id for the dialog element and its ARIA title/description ids. |
| `title` | `string` | `'Confirm action'` | The dialog heading. |
| `description` | `string` | `'Are you sure you want to continue?'` | Explanatory message describing the consequence of confirming. |
| `confirmLabel` | `string` | `'Confirm'` | Label of the default confirm button. |
| `cancelLabel` | `string` | `'Cancel'` | Label of the cancel button. |
| `variant` | `'danger'\|'brand'` | `'danger'` | Visual emphasis of the confirmation icon and default confirm button. |
| `open` | `boolean` | `false` | Whether the dialog renders open on connect. |
| `turbo` | `boolean` | `false` | When true, handles Turbo `data-turbo-confirm` prompts while connected instead of `window.confirm()`. |

| Block | Description |
| --- | --- |
| `trigger` | Optional trigger control; spread `confirm_trigger_attrs` or call `uxor-confirm-dialog#open`. |
| `content` | Optional extra body content between the description and footer actions. |
| `confirm` | Optional custom confirm control (such as a CSRF-protected POST form); defaults to a button calling `uxor-confirm-dialog#confirm`. |
