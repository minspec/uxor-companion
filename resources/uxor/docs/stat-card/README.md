# Stat Card

A key figure with its label and, optionally, how it changed over a period.

```twig {"preview":true}
<div class="@container w-full">
    <div class="grid gap-4 @2xl:grid-cols-3">
        <twig:StatCard label="Revenue" value="$48,250" trend="up" change="12%" period="vs last month" />
        <twig:StatCard label="Refunds" value="$1,920" trend="down" change="3.4%" period="vs last month" />
        <twig:StatCard label="Active customers" value="1,284" />
    </div>
</div>
```

## Installation

```bash
php bin/console ux:install stat-card --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:StatCard label="Revenue" value="{{ revenue|format_currency('USD') }}" trend="up | down" change="12%" period="vs last month" />
```

The trend is announced to screen readers ("Increased by 12%"), not only shown by the arrow and color.

Lay the cards out by the room they get, not the screen's width: a page with a sidebar leaves a tablet little room
for three columns. The example above is a [container](https://tailwindcss.com/docs/responsive-design#container-queries)
(`@container`) whose grid takes three columns from `@2xl` (42rem) up. Inside a container narrower than `@3xs` (16rem),
such as a grid cell marked `@container`, the value is a step smaller (`text-2xl`); a value still too long for its card
wraps instead of spilling out of it.

## API Reference

### `<twig:StatCard>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `label` | `string` | _required_ | What the value measures. |
| `value` | `string` | _required_ | The value, already formatted. |
| `trend` | `'up'\|'down'\|null` | `null` | The direction of the change, shown with an arrow and a color. |
| `change` | `string\|null` | `null` | The size of the change, already formatted (e.g. "12%"). |
| `period` | `string\|null` | `null` | The period the change compares to (e.g. "vs last month"). |

| Block | Description |
| --- | --- |
| `content` | Extra content below the value, e.g. a sparkline or a link. |
