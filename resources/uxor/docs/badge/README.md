# Badge

The badge component can be used to complement other elements such as buttons or text elements as a label or to show the count of a given data, such as the number of comments for an article or how much time has passed by since a comment has been made.

```twig {"preview":true}
<div class="flex flex-wrap justify-center gap-4">
    <twig:Badge variant="brand">Brand</twig:Badge>
    <twig:Badge variant="alternative">Alternative</twig:Badge>
    <twig:Badge variant="gray">Gray</twig:Badge>
    <twig:Badge variant="danger">Danger</twig:Badge>
    <twig:Badge variant="success">Success</twig:Badge>
    <twig:Badge variant="warning">Warning</twig:Badge>
</div>
```

## Installation

```bash
php bin/console ux:install badge --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

When `as="a"`, `href` keeps a relative, `http(s)`, `mailto` or `tel` URL. Any other scheme renders `#`.

```twig
<twig:Badge
    variant="brand | alternative | gray | danger | success | warning"
    size="default | lg"
    shape="rounded | pill"
    border="none | bordered"
>
    Badge
</twig:Badge>
```

## Examples

### Bordered badges

This example can be used to add a border accent to the badge component.

```twig {"preview":true}
<div class="flex flex-wrap justify-center gap-4">
    <twig:Badge variant="brand" border="bordered">Brand</twig:Badge>
    <twig:Badge variant="alternative" border="bordered">Alternative</twig:Badge>
    <twig:Badge variant="gray" border="bordered">Gray</twig:Badge>
    <twig:Badge variant="danger" border="bordered">Danger</twig:Badge>
    <twig:Badge variant="success" border="bordered">Success</twig:Badge>
    <twig:Badge variant="warning" border="bordered">Warning</twig:Badge>
</div>
```

### Large badges

```twig {"preview":true}
<div class="flex flex-wrap justify-center gap-4">
    <twig:Badge variant="brand" size="lg">Brand</twig:Badge>
    <twig:Badge variant="alternative" size="lg">Alternative</twig:Badge>
    <twig:Badge variant="gray" size="lg">Gray</twig:Badge>
    <twig:Badge variant="danger" size="lg">Danger</twig:Badge>
    <twig:Badge variant="success" size="lg">Success</twig:Badge>
    <twig:Badge variant="warning" size="lg">Warning</twig:Badge>
</div>
```

### Pill badges

Use this example to make the corners even more rounded like pills for the badge component.

```twig {"preview":true}
<div class="flex flex-wrap justify-center gap-4">
    <twig:Badge variant="brand" shape="pill">Brand</twig:Badge>
    <twig:Badge variant="alternative" shape="pill">Alternative</twig:Badge>
    <twig:Badge variant="gray" shape="pill">Gray</twig:Badge>
    <twig:Badge variant="danger" shape="pill">Danger</twig:Badge>
    <twig:Badge variant="success" shape="pill">Success</twig:Badge>
    <twig:Badge variant="warning" shape="pill">Warning</twig:Badge>
</div>
```

### Badges as link

You can also use badges as anchor elements to link to another page.

```twig {"preview":true}
<div class="flex flex-wrap justify-center gap-4">
    <twig:Badge as="a" href="https://ux.symfony.com/" target="_blank" variant="brand" border="bordered">Brand</twig:Badge>
    <twig:Badge as="a" href="https://ux.symfony.com/" target="_blank" variant="alternative" border="bordered">Alternative</twig:Badge>
    <twig:Badge as="a" href="https://ux.symfony.com/" target="_blank" variant="gray" border="bordered">Gray</twig:Badge>
    <twig:Badge as="a" href="https://ux.symfony.com/" target="_blank" variant="danger" border="bordered">Danger</twig:Badge>
    <twig:Badge as="a" href="https://ux.symfony.com/" target="_blank" variant="success" border="bordered">Success</twig:Badge>
    <twig:Badge as="a" href="https://ux.symfony.com/" target="_blank" variant="warning" border="bordered">Warning</twig:Badge>
</div>
```

### Badges with icon

You can also use [SVG icons](https://ux.symfony.com/icons) inside the badge elements.

For this example, install Symfony UX Icons with `composer require symfony/ux-icons:^3.9`.

```twig {"preview":true}
<div class="flex flex-wrap justify-center gap-4">
    <twig:Badge variant="brand" border="bordered"><twig:ux:icon name="lucide:clock" class="h-3 w-3 me-1" aria-hidden="true"/> 2 min ago</twig:Badge>
    <twig:Badge variant="alternative" border="bordered"><twig:ux:icon name="lucide:clock" class="h-3 w-3 me-1" aria-hidden="true"/> 2 min ago</twig:Badge>
    <twig:Badge variant="gray" border="bordered"><twig:ux:icon name="lucide:clock" class="h-3 w-3 me-1" aria-hidden="true"/> 2 min ago</twig:Badge>
    <twig:Badge variant="danger" border="bordered"><twig:ux:icon name="lucide:clock" class="h-3 w-3 me-1" aria-hidden="true"/> 2 min ago</twig:Badge>
    <twig:Badge variant="success" border="bordered"><twig:ux:icon name="lucide:clock" class="h-3 w-3 me-1" aria-hidden="true"/> 2 min ago</twig:Badge>
    <twig:Badge variant="warning" border="bordered"><twig:ux:icon name="lucide:clock" class="h-3 w-3 me-1" aria-hidden="true"/> 2 min ago</twig:Badge>
</div>
```

## API Reference

### `<twig:Badge>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `variant` | `'brand'\|'alternative'\|'gray'\|'danger'\|'success'\|'warning'` | `'brand'` | The visual style variant. |
| `size` | `'default'\|'lg'` | `'default'` | The badge size. |
| `shape` | `'rounded'\|'pill'` | `'rounded'` | The badge shape. |
| `border` | `'none'\|'bordered'` | `'none'` | The badge border. |
| `as` | `'div'\|'span'\|'a'` | `'div'` | The HTML tag to render; any other value renders a `div`. |
| `href` | `string\|null` | `null` | The link when `as="a"`; a URL other than relative, http(s), mailto or tel renders `#`. |

| Block | Description |
| --- | --- |
| `content` | The badge label or content. |
