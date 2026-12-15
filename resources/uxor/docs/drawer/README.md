# Drawer

A panel sliding over one side of the page, for navigation, filters or details, as a native `<dialog>`.

```twig {"preview":true}
<div class="min-h-90">
    <twig:Drawer id="filters" open>
        <twig:Drawer:Trigger>
            <twig:Button variant="outline" {{ ...drawer_trigger_attrs }}>Filters</twig:Button>
        </twig:Drawer:Trigger>
        <twig:Drawer:Content>
            <twig:Drawer:Header>
                <twig:Drawer:Title>Filters</twig:Drawer:Title>
            </twig:Drawer:Header>
            <twig:Drawer:Body>
                <p>Narrow the list down by status and date.</p>
                <twig:Drawer:Close>
                    <twig:Button {{ ...drawer_close_attrs }}>Apply</twig:Button>
                </twig:Drawer:Close>
            </twig:Drawer:Body>
        </twig:Drawer:Content>
    </twig:Drawer>
</div>
```

## Installation

```bash
php bin/console ux:install drawer --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`, `dialog`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Drawer id="menu" placement="left | right | top | bottom" :modal="true" :open="false">
    <twig:Drawer:Trigger>
        <twig:Button {{ ...drawer_trigger_attrs }}>Open</twig:Button>
    </twig:Drawer:Trigger>
    <twig:Drawer:Content>
        <twig:Drawer:Header><twig:Drawer:Title>Title</twig:Drawer:Title></twig:Drawer:Header>
        <twig:Drawer:Body>…</twig:Drawer:Body>
    </twig:Drawer:Content>
</twig:Drawer>
```

Spread `drawer_trigger_attrs` on the element that opens the drawer, inside `Drawer:Trigger`, and `drawer_close_attrs` on any element that closes it, inside `Drawer:Close`. `Drawer:Content` also shows a close button in its corner; `:showCloseButton="false"` removes it. The `<dialog>` element's id is `drawer-<id>`.

A modal drawer traps focus and makes the page inert (native `showModal()`); Escape or a click on the backdrop closes it. With `:modal="false"` the page stays usable and Escape still closes the drawer while focus is inside it.

Opening a drawer slides and fades the panel in from its placement edge over `--uxor-motion-duration-normal` (150 ms by default), and a modal drawer also fades in its backdrop; focus moves inside as it opens. Closing transitions the panel (`translate`, `opacity`) and modal backdrop out over `--uxor-motion-duration-normal` (150 ms) before closing, and is immediate under `prefers-reduced-motion: reduce` (which also skips the entrance) or before Turbo caches the page.

In a Live Component, an open drawer stays open across a re-render. A re-render that replaces the drawer's container (a wrapper whose id changes) moves the `<dialog>` to a new controller: the old one disconnects without an error, and the new one starts as its `open` value says, closed by default, its triggers collapsed and the page not left inert.

Whether a `turbo:before-cache` leaves the drawer open (a frame visit promoted to history, a `data-turbo-permanent`
element) is answered by the `turbo` recipe's module (`assets/lib/uxor-turbo.js`), and the entrance/exit transition
helpers live in the `dialog` recipe's module (`assets/lib/uxor-dialog.js`), both installed with `ux:install drawer`.

## API Reference

### `<twig:Drawer>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _required_ | Unique identifier used to generate the drawer's ids. |
| `open` | `boolean` | `false` | Whether the drawer is open on initial render. |
| `modal` | `boolean` | `true` | Whether the drawer is modal (page inert, focus trapped, backdrop) or sits beside the page. |
| `placement` | `'left'\|'right'\|'top'\|'bottom'` | `'left'` | The side of the viewport the drawer is docked to. |

| Block | Description |
| --- | --- |
| `content` | The drawer structure: `Drawer:Trigger` and `Drawer:Content`. |

### `<twig:Drawer:Body>`

| Block | Description |
| --- | --- |
| `content` | The drawer's main content. |

### `<twig:Drawer:Close>`

| Block | Description |
| --- | --- |
| `content` | An element (e.g., a `Button`) that closes the drawer; spread `drawer_close_attrs` on it. |

### `<twig:Drawer:Content>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `showCloseButton` | `boolean` | `true` | Whether to display the close button in the top-right corner. |

| Block | Description |
| --- | --- |
| `content` | The drawer content, typically `Drawer:Header` and `Drawer:Body`. |

### `<twig:Drawer:Header>`

| Block | Description |
| --- | --- |
| `content` | The header, typically a `Drawer:Title`. |

### `<twig:Drawer:Title>`

| Block | Description |
| --- | --- |
| `content` | The title of the drawer, which names the dialog. |

### `<twig:Drawer:Trigger>`

| Block | Description |
| --- | --- |
| `content` | The element (e.g., a `Button`) that opens the drawer; spread `drawer_trigger_attrs` on it. |
