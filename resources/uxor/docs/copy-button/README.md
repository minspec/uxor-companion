# Copy Button

A one-click clipboard button with visual check feedback, screen-reader live announcement, and Turbo cache cleanup.

```twig {"preview":true}
<div class="flex flex-wrap items-center gap-3">
    <code id="install-snippet" class="rounded-base border border-default bg-neutral-secondary-soft px-3 py-2 font-mono text-xs text-heading">php bin/console ux:install copy-button</code>
    <twig:CopyButton target="#install-snippet" />
    <twig:CopyButton value="https://example.com/docs/copy-button" :iconOnly="true" label="Copy docs link" />
</div>
```

## Installation

```bash
php bin/console ux:install copy-button --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
{# Copy a non-secret literal value (public URLs only) #}
<twig:CopyButton value="https://example.com/docs/getting-started" label="Copy docs link" copiedLabel="Link copied" />

{# Copy a one-time secret from an ephemeral target on a no-cache response #}
<div data-controller="uxor-ephemeral" class="flex items-center gap-2">
    <code id="webhook-secret">{{ webhookSecret }}</code>
    <twig:CopyButton target="#webhook-secret" :iconOnly="true" label="Copy secret" />
</div>
```

- **Secrets & `value` vs `target`:** `value` is rendered in a `data-uxor-copy-button-value-value` attribute and stays in Turbo cached snapshots — use it only for non-secret text (**public URLs only**, CLI commands, public IDs). Treat credentials, API tokens, and capability-bearing URLs (invite links, password-reset links, signed download URLs) as secrets: render them inside a non-live `data-controller="uxor-ephemeral"` container on a `<meta name="turbo-cache-control" content="no-cache">` / `Cache-Control: no-store` response and point `CopyButton` at them with a unique `target="#..."` selector. `target` fails closed unless `querySelectorAll()` matches exactly one element in the button's root so duplicate IDs or classes cannot poison the clipboard.

- **Accessible feedback:** copies via `navigator.clipboard.writeText()` (with a modal-safe fallback), swaps the copy icon and label for `copiedLabel` while preserving custom block content, and writes `copiedLabel` into a visually hidden `aria-live="polite"` status element.
- **Turbo:** resets back to the resting state on `turbo:before-cache` (leaving promoted-frame and permanent elements undisturbed while on screen) and clears stale cached `"Copied"` state on `connect()`.

## API Reference

### `<twig:CopyButton>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `value` | `string\|null` | `null` | Non-secret literal text to copy to the clipboard (stored in a DOM data attribute; for secrets or one-time tokens, use `target` pointing into an ephemeral, `no-cache` element instead). |
| `target` | `string\|null` | `null` | CSS selector of an element whose `.value` or text content should be copied when `value` is omitted. |
| `label` | `string` | `'Copy'` | The default button label (also used as accessible label when `iconOnly` is true). |
| `copiedLabel` | `string` | `'Copied'` | Feedback text shown and announced after copying. |
| `variant` | `'brand'\|'secondary'\|'tertiary'\|'success'\|'danger'\|'warning'\|'dark'\|'ghost'\|'outline'\|'outline-brand'\|'outline-success'\|'outline-danger'\|'outline-warning'` | `'outline'` | The Button visual style variant. |
| `size` | `'default'\|'xs'\|'sm'\|'lg'\|'xl'\|'icon'\|'icon-xs'\|'icon-sm'` | `'sm'` | The Button size. |
| `iconOnly` | `boolean` | `false` | Whether to render only the icon (keeping an accessible name). |
| `disabled` | `boolean` | `false` | Whether the copy button is disabled. |
| `resetDelay` | `int` | `2000` | Milliseconds before the button resets to its default state. |

| Block | Description |
| --- | --- |
| `content` | Optional custom button label; defaults to the `label` prop. |
