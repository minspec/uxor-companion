# Label

A text element that identifies form controls and other content.

For this example, install the [input](../input/README.md) recipe.

```twig {"preview":true}
<div>
    <twig:Label for="text">Company</twig:Label>
    <twig:Input id="text" type="text" />
</div>
```

## Installation

```bash
php bin/console ux:install label --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Label for="email">Your email address</twig:Label>
```

## API Reference

### `<twig:Label>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `variant` | `'default'\|'invalid'` | `'default'` | The visual style variant. |

| Block | Description |
| --- | --- |
| `content` | The label text for a form control. |
