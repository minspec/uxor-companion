# Command Palette

A `Cmd+K` / `Ctrl+K` quick-search and command modal built on native `<dialog>`, with live client filtering, keyboard navigation, and Turbo cache cleanup.

```twig {"preview":true}
<twig:CommandPalette id="preview-palette">
    <twig:CommandPalette:Group heading="Navigation">
        <twig:CommandPalette:Item href="#" keywords="home overview metrics" shortcut="G D">
            <twig:ux:icon name="lucide:layout-grid" class="size-4 shrink-0 text-body" aria-hidden="true" />
            <span>Dashboard</span>
        </twig:CommandPalette:Item>
        <twig:CommandPalette:Item href="#" keywords="sales billing invoices" shortcut="G O">
            <twig:ux:icon name="lucide:shopping-cart" class="size-4 shrink-0 text-body" aria-hidden="true" />
            <span>Orders</span>
        </twig:CommandPalette:Item>
    </twig:CommandPalette:Group>
    <twig:CommandPalette:Group heading="Account">
        <twig:CommandPalette:Item href="#" keywords="settings user">
            <twig:ux:icon name="lucide:user" class="size-4 shrink-0 text-body" aria-hidden="true" />
            <span>Profile settings</span>
        </twig:CommandPalette:Item>
    </twig:CommandPalette:Group>
</twig:CommandPalette>
```

## Installation

```bash
php bin/console ux:install command-palette --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`, `dialog`, `kbd`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Place `<twig:CommandPalette>` in the `navbar_search` block of `layouts/app.html.twig`:

```twig
{% block navbar_search %}
    <twig:CommandPalette id="app-palette">
        <twig:CommandPalette:Group heading="Quick actions">
            <twig:CommandPalette:Item href="{{ path('app_dashboard') }}" keywords="home">Dashboard</twig:CommandPalette:Item>
            <twig:CommandPalette:Item href="{{ path('app_settings_profile') }}" keywords="account">Settings</twig:CommandPalette:Item>
        </twig:CommandPalette:Group>
    </twig:CommandPalette>
{% endblock %}
```

- **Keyboard:** press `Cmd+K` / `Ctrl+K` to toggle (ignored when another handler already prevented it or another modal `<dialog>` is open), type to filter across text and `keywords`, use `ArrowUp` / `ArrowDown` to move selection, `Enter` or click to run the active item and close the palette, and `Esc` to close.
- **Turbo:** closes and clears the filter input on `turbo:before-cache` (keeping `data-turbo-permanent` palettes open across visits) so cached snapshots start closed.

Dialog entrance and exit transitions use the shared `dialog` recipe (`assets/lib/uxor-dialog.js`), installed automatically with `command-palette`.

## API Reference

### `<twig:CommandPalette>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _generated_ | Unique id for the command palette dialog. |
| `label` | `string` | `'Command palette'` | Accessible name of the command dialog. |
| `placeholder` | `string` | `'Type a command or search…'` | Placeholder shown in the search input. |
| `emptyText` | `string` | `'No matching commands.'` | Empty-state text shown when no items match the query. |
| `shortcut` | `boolean` | `true` | Whether `Cmd+K` / `Ctrl+K` toggles the palette globally. |
| `open` | `boolean` | `false` | Whether the dialog renders open on connect. |

| Block | Description |
| --- | --- |
| `trigger` | Trigger button opening the command palette; spread `palette_trigger_attrs`. |
| `content` | The `CommandPalette:Group` sections and `CommandPalette:Item` commands. |

### `<twig:CommandPalette:Group>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `heading` | `string` | _required_ | Visible heading for this group of commands. |
| `id` | `string\|null` | `null` | Optional stable id for the group heading (`aria-labelledby`). |

| Block | Description |
| --- | --- |
| `content` | The `CommandPalette:Item` entries belonging to this group. |

### `<twig:CommandPalette:Item>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `as` | `'a'\|'button'` | `'a'` | The HTML tag to render; any other value renders an `a`. |
| `href` | `string\|null` | `null` | Destination link when `as="a"`; unsafe URLs render `#`. |
| `keywords` | `string` | `''` | Extra space-separated keywords matched during filtering. |
| `shortcut` | `string\|null` | `null` | Optional keyboard shortcut hint shown on the trailing edge. |

| Block | Description |
| --- | --- |
| `content` | The command label and optional leading icon. |
