# Empty State

What a list or page shows when it has nothing yet, with a way forward.

For this example, install the [button](../button/README.md) recipe.

```twig {"preview":true}
<twig:EmptyState title="No orders yet" description="Orders appear here as soon as a customer checks out." class="w-full max-w-md rounded-base border border-dashed border-default-medium">
    <twig:block name="actions">
        <twig:Button>Create an order</twig:Button>
    </twig:block>
</twig:EmptyState>
```

## Installation

```bash
php bin/console ux:install empty-state --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:EmptyState title="Nothing here" description="Optional hint">
    <twig:block name="icon"><twig:ux:icon name="lucide:inbox" class="size-6" aria-hidden="true" /></twig:block>
    <twig:block name="actions">…</twig:block>
</twig:EmptyState>
```

## API Reference

### `<twig:EmptyState>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | _required_ | The headline saying what is empty. |
| `description` | `string\|null` | `null` | What to do about it. |

| Block | Description |
| --- | --- |
| `icon` | An icon illustrating the empty content. |
| `actions` | The actions leading out of the empty state, typically a button. |
