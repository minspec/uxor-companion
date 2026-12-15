# Indicator

Use the indicator component to show a number count, account status, or as a loading label positioned relative to the parent component coded with Tailwind CSS

```twig {"preview":true}
<div class="flex justify-center gap-4">
    <twig:Indicator variant="brand" />
    <twig:Indicator variant="gray" />
    <twig:Indicator variant="danger" />
    <twig:Indicator variant="success" />
    <twig:Indicator variant="warning" />
</div>
```

## Installation

```bash
php bin/console ux:install indicator --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Indicator
    variant="brand | gray | danger | success | warning"
>
    Value
</twig:Indicator>
```

## Examples

### Count indicator

This example can be used to show a number count inside the indicator and position it relative to a button component.

For this example, install the [button](../button/README.md) recipe and run `composer require symfony/ux-icons:^3.9`.

```twig {"preview":true}
<twig:Button class="relative">
    <twig:ux:icon name="lucide:mail" class="size-4 me-1.5 -ms-0.5" aria-hidden="true" />
    <span class="sr-only">Notifications</span>
    Messages
    <twig:Indicator variant="danger" size="lg" class="absolute -top-2 -end-2 border-2 border-buffer">8</twig:Indicator>
</twig:Button>
```

## API Reference

### `<twig:Indicator>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `variant` | `'brand'\|'gray'\|'danger'\|'success'\|'warning'` | `'brand'` | The visual style variant. |
| `size` | `'default'\|'lg'` | `'default'` | The badge size. |

| Block | Description |
| --- | --- |
| `content` | The value. |
