# Password Input

A password field with an accessible show/hide toggle, optional live strength meter, and automatic masking before Turbo caches the page.

```twig {"preview":true}
<div class="w-full max-w-sm space-y-4">
    <div class="space-y-1.5">
        <twig:Label for="preview-current-password">Current password</twig:Label>
        <twig:PasswordInput id="preview-current-password" name="current_password" placeholder="Enter your password" />
    </div>
    <div class="space-y-1.5">
        <twig:Label for="preview-new-password">New password</twig:Label>
        <twig:PasswordInput id="preview-new-password" name="new_password" autocomplete="new-password" placeholder="Create a strong password" :showStrength="true" />
    </div>
</div>
```

## Installation

```bash
php bin/console ux:install password-input --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `input`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:FormField for="new_password" label="New password" help="Use at least 12 characters with mixed case, digits, and a symbol.">
    <twig:PasswordInput id="new_password" name="new_password" autocomplete="new-password" :showStrength="true" :required="true" />
</twig:FormField>
```

- **Form, Turbo & bfcache safety:** `uxor-password-input` re-masks the field on form `submit` (preventing browsers from saving revealed passwords in autofill history), resets visibility and strength on `form.reset()`, forces the input back to `type="password"` on `turbo:before-cache` across full Drive navigations (exempting only promoted-frame caching while the page stays on screen, never `data-turbo-permanent` ancestors), clears and re-masks revealed passwords on `pagehide` and persisted `pageshow` (native browser bfcache), and clears and re-masks any revealed password restored from a cached snapshot on `connect()`.
- **Accessibility & Strict CSP:** the visibility toggle swaps `aria-label` without stealing focus from the button; the optional strength meter links via `aria-describedby`, supports localized `strengthLabels`, and toggles four semantic Tailwind bars via `data-level` (`0`–`4`) with zero inline `style` attributes.

## API Reference

### `<twig:PasswordInput>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _generated_ | Unique id for the `<input>`, matching its `<label for="…">`. |
| `name` | `string\|null` | `null` | The form field name attribute. |
| `value` | `string\|null` | `null` | The initial value (normally omitted for passwords). |
| `placeholder` | `string\|null` | `null` | Placeholder text shown when empty. |
| `autocomplete` | `string` | `'current-password'` | HTML `autocomplete` token (`current-password`, `new-password`, `off`). |
| `showLabel` | `string` | `'Show password'` | Accessible label of the toggle button while the password is hidden. |
| `hideLabel` | `string` | `'Hide password'` | Accessible label of the toggle button while the password is visible. |
| `showStrength` | `boolean` | `false` | Whether to render a live 4-segment strength indicator below the field. |
| `strengthLabels` | `array` | `['', 'Weak', 'Fair', 'Good', 'Strong']` | Five localized strength labels for levels 0–4 (`['', 'Weak', 'Fair', 'Good', 'Strong']`). |
| `disabled` | `boolean` | `false` | Whether the field and toggle are disabled. |
| `required` | `boolean` | `false` | Whether the field is required. |
