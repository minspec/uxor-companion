# Breadcrumb

A trail of links showing where the current page sits in the site hierarchy.

```twig {"preview":true}
<twig:Breadcrumb>
    <twig:Breadcrumb:Item href="#">
        <twig:ux:icon name="lucide:house" class="size-4" aria-hidden="true" />
        Home
    </twig:Breadcrumb:Item>
    <twig:Breadcrumb:Item href="#">Projects</twig:Breadcrumb:Item>
    <twig:Breadcrumb:Item>[Project name]</twig:Breadcrumb:Item>
</twig:Breadcrumb>
```

## Installation

```bash
php bin/console ux:install breadcrumb --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Breadcrumb label="Breadcrumb">
    <twig:Breadcrumb:Item href="{{ path('app_home') }}">Home</twig:Breadcrumb:Item>
    <twig:Breadcrumb:Item>Current page</twig:Breadcrumb:Item>
</twig:Breadcrumb>
```

An item without `href` is the current page (`aria-current="page"`). Separators are drawn by the items, so the trail can wrap.

## API Reference

### `<twig:Breadcrumb>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `label` | `string` | `'Breadcrumb'` | The accessible name of the navigation landmark. |

| Block | Description |
| --- | --- |
| `content` | The trail, one `Breadcrumb:Item` per level, the current page last. |

### `<twig:Breadcrumb:Item>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `href` | `string\|null` | `null` | The link of the level; without one the item is the current page. A URL other than relative, http(s), mailto or tel renders `#`. |

| Block | Description |
| --- | --- |
| `content` | The label of the level, optionally with a leading icon. |
