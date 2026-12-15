# Navbar

The bar on top of the app: brand, navigation menu, search, actions, and the menu button opening the sidebar or a mobile nav on small screens.

For this example, install the [button](../button/README.md) and [input](../input/README.md) recipes.

```twig {"preview":true}
<twig:Navbar sidebarId="sidebar-preview" class="w-full rounded-base border">
    <twig:block name="brand"><a href="#" class="text-lg font-semibold text-heading">[Product name]</a></twig:block>
    <twig:block name="search">
        <twig:Input type="search" placeholder="Search" aria-label="Search" class="max-w-xs" />
    </twig:block>
    <twig:block name="actions">
        <twig:Button variant="outline" size="sm">Sign in</twig:Button>
    </twig:block>
</twig:Navbar>
```

## Installation

```bash
php bin/console ux:install navbar --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

For this example, install the [nav-menu](../nav-menu/README.md) and [theme-toggle](../theme-toggle/README.md) recipes.

```twig
<twig:Navbar sidebarId="sidebar">
    <twig:block name="brand">…</twig:block>
    <twig:block name="nav"><twig:NavMenu id="site-nav">…</twig:NavMenu></twig:block>
    <twig:block name="search">…</twig:block>
    <twig:block name="actions"><twig:ThemeToggle /></twig:block>
</twig:Navbar>
```

The `nav` block, after the brand, holds the site's navigation, typically a [`NavMenu`](../nav-menu/README.md) with
its submenus. The bar wraps it in a `<nav>` named by `navLabel` (`Site` by default) and shows it from Tailwind's `md`
breakpoint up; on smaller screens, render the same menu in a `MobileNav` (below).

On a phone (below Tailwind's `sm` breakpoint) the `search` block takes a row of its own under the brand and the
actions, so the field stays wide enough to type in; a brand too long for the bar wraps to a second line. The actions
always stay inside the bar, on its right.

With `sidebarId`, a menu button (small screens only) opens that `Sidebar` over the page. For a modal drawer holding the
navigation instead, put a [`MobileNav`](../mobile-nav/README.md) in the `menu` block, at the start of the bar, and
leave `sidebarId` out:

For this example, install the [mobile-nav](../mobile-nav/README.md) recipe.

```twig
<twig:Navbar>
    <twig:block name="menu"><twig:MobileNav>…</twig:MobileNav></twig:block>
    <twig:block name="brand">…</twig:block>
</twig:Navbar>
```

## API Reference

### `<twig:Navbar>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `sidebarId` | `string\|null` | `null` | The id of the `Sidebar` the menu button opens on small screens; no button without it. |
| `menuLabel` | `string` | `'Open menu'` | The accessible name of the menu button. |
| `navLabel` | `string` | `'Site'` | The accessible name of the navigation in the `nav` block. |

| Block | Description |
| --- | --- |
| `nav` | The site's navigation, typically a `NavMenu`, shown from Tailwind's `md` breakpoint up (render it in a `MobileNav` for small screens). |
| `search` | A search form or other central content; below Tailwind's `sm` breakpoint, a row of its own under the brand and actions. |
| `menu` | The menu button of small screens holding the app's navigation, typically a `MobileNav` (in place of `sidebarId`). |
| `brand` | The brand: logo and product name, usually a link home. |
| `actions` | Actions on the right: notifications, theme toggle, user menu. |
