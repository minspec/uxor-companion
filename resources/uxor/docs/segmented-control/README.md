# Segmented Control

An exclusive pill switcher with roving-tabindex keyboard navigation, RTL support, optional form input binding, and change events.

```twig {"preview":true}
<div class="flex flex-wrap items-center gap-4">
    <twig:SegmentedControl value="30d" label="Time period">
        <twig:SegmentedControl:Item value="7d">7 days</twig:SegmentedControl:Item>
        <twig:SegmentedControl:Item value="30d">30 days</twig:SegmentedControl:Item>
        <twig:SegmentedControl:Item value="90d">90 days</twig:SegmentedControl:Item>
    </twig:SegmentedControl>
    <twig:SegmentedControl value="monthly" size="sm" label="Billing interval">
        <twig:SegmentedControl:Item value="monthly">Monthly</twig:SegmentedControl:Item>
        <twig:SegmentedControl:Item value="annual">Annual</twig:SegmentedControl:Item>
    </twig:SegmentedControl>
</div>
```

## Installation

```bash
php bin/console ux:install segmented-control --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:SegmentedControl name="billing_cycle" value="annual" label="Billing cycle" data-action="uxor-segmented-control:change->pricing#switch">
    <twig:SegmentedControl:Item value="monthly">Monthly</twig:SegmentedControl:Item>
    <twig:SegmentedControl:Item value="annual">Annual (save 20%)</twig:SegmentedControl:Item>
</twig:SegmentedControl>
```

- **Keyboard:** `ArrowLeft`, `ArrowRight` (flipped in RTL), `ArrowUp`, `ArrowDown`, `Home`, and `End` (without modifier keys) move focus and selection across enabled items; if the active item is disabled or removed, the tab stop recovers to the first enabled item.
- **Forms & events:** passing `name` keeps a hidden `<input>` synchronized, emits native `input` and `change`, and follows `form.reset()` (including `uxor-form-reset` after Turbo Back); selecting any item also dispatches `uxor-segmented-control:change` (`detail: { value }`).

## API Reference

### `<twig:SegmentedControl>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `value` | `string\|null` | `null` | The initially selected option value; defaults to the first enabled item on connect. |
| `name` | `string\|null` | `null` | Optional form field name; when set, renders a synchronized hidden `<input>`. |
| `label` | `string` | `'Options'` | Accessible name of the option group (`aria-label`). |
| `size` | `'sm'\|'default'` | `'default'` | The control size. |

| Block | Description |
| --- | --- |
| `content` | The options, typically `SegmentedControl:Item` components. |

### `<twig:SegmentedControl:Item>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `value` | `string` | _required_ | The option value reported on selection. |
| `disabled` | `boolean` | `false` | Whether the option is disabled. |

| Block | Description |
| --- | --- |
| `content` | The option label and/or icon. |
