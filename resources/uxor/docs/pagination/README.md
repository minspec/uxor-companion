# Pagination

Page navigation for splitting a list or dataset across pages, with numbered links, an active page state (`aria-current="page"`), and text or icon previous/next controls.

```twig {"preview":true}
<twig:Pagination>
    <twig:Pagination:Content>
        <twig:Pagination:Item>
            <twig:Pagination:Previous href="#" />
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#">1</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#" active>2</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#">3</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Next href="#" />
        </twig:Pagination:Item>
    </twig:Pagination:Content>
</twig:Pagination>
```

## Installation

```bash
php bin/console ux:install pagination --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

`Pagination:Link href` keeps a relative, `http(s)`, `mailto` or `tel` URL. Any other scheme renders `#`.

```twig
<twig:Pagination>
    <twig:Pagination:Content>
        <twig:Pagination:Item>
            <twig:Pagination:Previous href="#" />
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#">1</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#" active>2</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#">3</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Next href="#" />
        </twig:Pagination:Item>
    </twig:Pagination:Content>
</twig:Pagination>
```

When the links exceed the width of their container, they wrap onto centered rows and keep their order and size.

The `active` link is the current page: it gets `aria-current="page"` and the brand's soft background, its number in
`text-fg-brand-strong` (at least 4.5:1 in both themes, as the kit's other current items).

## Examples

### As icon

The following pagination component example shows how you can use [SVG icons](https://ux.symfony.com/icons) instead of text to show the previous and next pages.

```twig {"preview":true}
<twig:Pagination>
    <twig:Pagination:Content>
        <twig:Pagination:Item>
            <twig:Pagination:Previous asIcon href="#" />
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#">1</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#" active>2</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Link href="#">3</twig:Pagination:Link>
        </twig:Pagination:Item>
        <twig:Pagination:Item>
            <twig:Pagination:Next asIcon href="#" />
        </twig:Pagination:Item>
    </twig:Pagination:Content>
</twig:Pagination>
```

## API Reference

### `<twig:Pagination>`

| Block | Description |
| --- | --- |
| `content` | The pagination structure, typically a `Pagination:Content`. |

### `<twig:Pagination:Content>`

| Block | Description |
| --- | --- |
| `content` | The pagination items, typically multiple `Pagination:Item` components. |

### `<twig:Pagination:Item>`

| Block | Description |
| --- | --- |
| `content` | The pagination item content, typically a `Pagination:Link`. |

### `<twig:Pagination:Link>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `active` | `boolean` | `false` | Whether this is the current page. |
| `href` | `string` | `'#'` | The page link; a URL other than relative, http(s), mailto or tel renders `#`. |

| Block | Description |
| --- | --- |
| `content` | The page number or navigation icon. |

### `<twig:Pagination:Next>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `asIcon` | `boolean` | `false` | Whether to render only the chevron icon instead of the text label. |

### `<twig:Pagination:Previous>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `asIcon` | `boolean` | `false` | Whether to render only the chevron icon instead of the text label. |
