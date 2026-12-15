# Page Header

The top of a page: its title, a short description and the page's actions.

For this example, install the [button](../button/README.md) recipe.

```twig {"preview":true}
<twig:PageHeader title="Orders" description="Every order placed in the last 30 days." class="w-full">
    <twig:block name="actions">
        <twig:Button variant="outline">Export</twig:Button>
        <twig:Button>New order</twig:Button>
    </twig:block>
</twig:PageHeader>
```

## Installation

```bash
php bin/console ux:install page-header --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

For this example, install the [breadcrumb](../breadcrumb/README.md) recipe.

```twig
<twig:PageHeader title="Page title" description="Optional description">
    <twig:block name="before"><twig:Breadcrumb>…</twig:Breadcrumb></twig:block>
    <twig:block name="actions">…</twig:block>
</twig:PageHeader>
```

The `layouts` recipe's `app.html.twig` renders a `PageHeader` from its `page_title`, `page_description`, `page_before` and `page_actions` blocks: pages that extend it fill those blocks instead.

## API Reference

### `<twig:PageHeader>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | _required_ | The page title, rendered as the page's `h1`. |
| `description` | `string\|null` | `null` | A line describing the page. |

| Block | Description |
| --- | --- |
| `before` | Content above the title, typically a `Breadcrumb`. |
| `actions` | The page's actions, typically buttons. |
