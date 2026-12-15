# Sidebar

The app's main navigation: grouped links with icons and counts, collapsible to icons, opened over the page on small screens.

```twig {"preview":true}
<div data-turbo="false" class="h-96 w-full max-w-md overflow-hidden rounded-base border border-default">
    <p id="dashboard" tabindex="-1" class="hidden target:block">Dashboard: two orders are ready to ship.</p>
    <p id="inbox" tabindex="-1" class="hidden target:block">Inbox: the confirmation for order #1042 is unread.</p>
    <p id="profile" tabindex="-1" class="hidden target:block">Profile: Alex Morgan.</p>
    <twig:Sidebar id="sidebar-preview" storageKey="sidebar-preview">
        <twig:block name="header"><span class="text-lg font-semibold text-heading">[Product name]</span></twig:block>
        <twig:Sidebar:Group label="Overview">
            <twig:Sidebar:Item href="#dashboard" :active="true">
                <twig:block name="icon"><twig:ux:icon name="lucide:chart-pie" class="size-5" /></twig:block>
                Dashboard
            </twig:Sidebar:Item>
            <twig:Sidebar:Item href="#inbox" badge="3" :active="false">
                <twig:block name="icon"><twig:ux:icon name="lucide:inbox" class="size-5" /></twig:block>
                Inbox
            </twig:Sidebar:Item>
        </twig:Sidebar:Group>
        <twig:Sidebar:Group label="Account">
            <twig:Sidebar:Item href="#profile" :active="false">
                <twig:block name="icon"><twig:ux:icon name="lucide:user" class="size-5" /></twig:block>
                Profile
            </twig:Sidebar:Item>
        </twig:Sidebar:Group>
    </twig:Sidebar>
</div>
```

## Installation

```bash
php bin/console ux:install sidebar --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `navigation`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Sidebar id="sidebar" data-turbo-permanent>
    <twig:block name="header">…brand…</twig:block>
    <twig:Sidebar:Group label="Overview">
        <twig:Sidebar:Item href="{{ path('app_dashboard') }}" route="app_dashboard" badge="3">
            <twig:block name="icon"><twig:ux:icon name="lucide:chart-pie" class="size-5" /></twig:block>
            Dashboard
        </twig:Sidebar:Item>
    </twig:Sidebar:Group>
</twig:Sidebar>
```

- **Active item:** on every page, Turbo visits included, the controller marks the item whose link has the current URL's path; a link to a fragment of the page (`#…`) is never marked. `route` also marks it on the server, before the controller connects. `:active` forces the state and turns the URL matching off for the whole sidebar, so do not use it in a `data-turbo-permanent` sidebar: Turbo keeps the first page's sidebar, and its forced state with it.
- **Turbo:** add `data-turbo-permanent` to keep the sidebar, its collapsed state and its scroll position across visits, Back and Forward. Turbo needs an `id` for this; the sidebar always has one (`sidebar` by default). Where `localStorage` is unavailable (blocked site data), the collapsed state is not saved: it holds across Turbo visits and goes at the next page load.
- **Small screens:** the sidebar is hidden. The `Navbar` menu button opens it over the page, and Escape closes it, as do a Turbo visit, Back, Forward and the screen growing to where the sidebar sits beside the page; the menu button's `aria-expanded` follows, on a page Turbo restores from its cache too. To open it from another button, dispatch a `uxor-sidebar:toggle` event on `window` with the sidebar's id: `window.dispatchEvent(new CustomEvent('uxor-sidebar:toggle', {detail: {id: 'sidebar'}}))`. For a modal drawer instead (the page behind inert, a backdrop, closed by links and Turbo visits), render the same navigation in a [`MobileNav`](../mobile-nav/README.md), as the `layouts` app layout does.
- **Motion:** collapsing animates the sidebar's width and turns its chevron; under `prefers-reduced-motion` both change
  at once.

Marking the current item and closing the sidebar opened over the page when the screen grows are the `navigation`
recipe's module (`assets/lib/uxor-navigation.js`), which `ux:install sidebar` installs with it.

## API Reference

### `<twig:Sidebar>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | `'sidebar'` | The sidebar's id: required by `data-turbo-permanent`, and targeted by the `Navbar` toggle. |
| `label` | `string` | `'Main'` | The accessible name of the navigation. |
| `storageKey` | `string` | `'sidebar-collapsed'` | The localStorage key of the collapsed state. |

| Block | Description |
| --- | --- |
| `header` | The top of the sidebar, typically the brand. |
| `content` | The navigation: `Sidebar:Group`s holding `Sidebar:Item`s. |

### `<twig:Sidebar:Group>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `label` | `string\|null` | `null` | The heading of the group, hidden while the sidebar is collapsed. |

| Block | Description |
| --- | --- |
| `content` | The group's `Sidebar:Item`s. |

### `<twig:Sidebar:Item>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `href` | `string` | _required_ | The link. A URL other than relative, http(s), mailto or tel renders `#`. |
| `route` | `string\|null` | `null` | A route name: the item is active when it is the current route (`app.current_route`). |
| `active` | `boolean\|null` | `null` | Forces the active state; when null, `route` or the controller (on the current URL) decide. |
| `badge` | `string\|int\|null` | `null` | A count or label shown at the end of the item. |

| Block | Description |
| --- | --- |
| `icon` | The item's icon, kept visible when the sidebar is collapsed. |
| `content` | The item's label. |
