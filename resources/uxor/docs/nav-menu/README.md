# Nav menu

The navbar's menu: links and buttons opening submenus of links, nested at any depth, as a disclosure navigation; the current page and its submenus are marked, and the same menu opens in place in a mobile nav's drawer.

For this example, install the [navbar](../navbar/README.md) recipe.

```twig {"preview":true}
<div data-turbo="false" class="h-72 w-full">
    <p id="overview" tabindex="-1" class="hidden target:block">Overview: this guide covers installation, forms and components.</p>
    <p id="installation" tabindex="-1" class="hidden target:block">Installation: add the toolkit to your application before installing its recipes.</p>
    <p id="fields" tabindex="-1" class="hidden target:block">Fields: give each control a label and a name for form submission.</p>
    <p id="validation" tabindex="-1" class="hidden target:block">Validation: show each field’s error beside its control.</p>
    <p id="components" tabindex="-1" class="hidden target:block">Components: compose a form from labels, inputs and buttons.</p>
    <p id="controllers" tabindex="-1" class="hidden target:block">Controllers: connect a Stimulus controller to add keyboard and pointer interactions.</p>
    <twig:Navbar navLabel="Product" class="w-full rounded-base border">
        <twig:block name="brand"><a href="#" class="text-lg font-semibold text-heading">[Product name]</a></twig:block>
        <twig:block name="nav">
            <twig:NavMenu id="nav-menu-preview">
                <twig:NavMenu:Link href="#overview">Overview</twig:NavMenu:Link>
                <twig:NavMenu:Submenu label="Guides">
                    <twig:NavMenu:Link href="#installation">Installation</twig:NavMenu:Link>
                    <twig:NavMenu:Submenu label="Forms">
                        <twig:NavMenu:Link href="#fields" :active="true">Fields</twig:NavMenu:Link>
                        <twig:NavMenu:Link href="#validation">Validation</twig:NavMenu:Link>
                    </twig:NavMenu:Submenu>
                </twig:NavMenu:Submenu>
                <twig:NavMenu:Submenu label="Reference">
                    <twig:NavMenu:Link href="#components">Components</twig:NavMenu:Link>
                    <twig:NavMenu:Link href="#controllers">Controllers</twig:NavMenu:Link>
                </twig:NavMenu:Submenu>
            </twig:NavMenu>
        </twig:block>
    </twig:Navbar>
</div>
```

## Installation

```bash
php bin/console ux:install nav-menu --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `navigation`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

For this example, install the [navbar](../navbar/README.md) recipe. Replace the `app_*` route names with routes from your application.

```twig
<twig:Navbar>
    <twig:block name="brand">…</twig:block>
    <twig:block name="nav">
        <twig:NavMenu id="site-nav">
            <twig:NavMenu:Link href="{{ path('app_pricing') }}" route="app_pricing">Pricing</twig:NavMenu:Link>
            <twig:NavMenu:Submenu label="Products">
                <twig:NavMenu:Link href="{{ path('app_products') }}" route="app_products">All products</twig:NavMenu:Link>
                <twig:NavMenu:Submenu label="Integrations">
                    <twig:NavMenu:Link href="{{ path('app_integration', {name: 'slack'}) }}">Slack</twig:NavMenu:Link>
                </twig:NavMenu:Submenu>
            </twig:NavMenu:Submenu>
        </twig:NavMenu>
    </twig:block>
</twig:Navbar>
```

- **Structure:** `NavMenu` is the list, `NavMenu:Link` a link and `NavMenu:Submenu` a button (`label`) opening a list of
  links and submenus, nested as deep as needed. It follows the WAI-ARIA disclosure navigation pattern, not the menu
  pattern: plain buttons with `aria-expanded` and `aria-controls`, and lists of links that Tab walks through. The
  menu is not a landmark: the `Navbar`'s `nav` block wraps it in a `<nav>` named by `navLabel`; elsewhere, put it in a
  `<nav>` with a name.
- **Ids:** each submenu's id is the `NavMenu`'s `id`, then the `name` of each submenu down to it (by default its
  label, lower-cased, spaces as `-`): `site-nav-products-integrations`. Give each `NavMenu` of a page its own `id`,
  and a submenu whose label is the same as a sibling's (or changes, as a count) a `name`.
- **Current page:** on every connect, Turbo visits included, the controller marks the link whose URL has the current
  path (`aria-current="page"`); a link to a fragment of the page (`#…`) is never marked. `route` also marks it on the
  server. `:active` forces the state and turns the URL matching off for the whole menu, so do not use it in a
  `data-turbo-permanent` navbar. The buttons of the submenus around the current page are highlighted.
- **Opening and closing:** a click, Enter or Space on a button opens or closes its submenu, and opening one closes
  the others (its own parents excepted). Escape closes the innermost open submenu holding the focus and gives the
  focus back to its button. A click outside, the focus leaving the menu, and a link inside followed in the same tab
  close them all. There are no arrow keys: Tab and Shift+Tab move through the buttons and the links shown.
- **Placement:** horizontal, a submenu opens under its button, and a nested one beside its parent, placed by the
  CSS next to their item, so they follow the bar on scroll and resize. One that would leave the viewport opens
  towards the other side (`data-flip`; a nested one near the bottom of the screen opens upwards, `data-flip-y`).
- **Turbo:** the submenus close before Turbo caches the page, so Back and Forward never show one open, and every
  visit renders them closed. The menu works on every page or inside a `data-turbo-permanent` navbar, which needs an
  `id`; it marks the current page again after each visit.
- **Small screens:** the `Navbar` shows its `nav` block from Tailwind's `md` breakpoint up. Below, render the same
  items in a [`MobileNav`](../mobile-nav/README.md), in a vertical `NavMenu` with another `id` (below); the `layouts`
  app layout does both from its `navbar_nav` block.
- **Motion:** a submenu's chevron turns with a transform transition (`--uxor-motion-duration-normal`) and its submenu panel enters with an `opacity` and `translate` transition (`opacity` only in vertical orientation, `--uxor-motion-duration-fast`); both stop under `prefers-reduced-motion`.

### In a mobile nav

```twig {"preview":true}
<div data-turbo="false" class="h-96 w-full max-w-xs rounded-base border border-default p-2">
    <p id="overview" tabindex="-1" class="hidden target:block">Overview: this guide covers installation, forms and components.</p>
    <p id="installation" tabindex="-1" class="hidden target:block">Installation: add the toolkit to your application before installing its recipes.</p>
    <p id="fields" tabindex="-1" class="hidden target:block">Fields: give each control a label and a name for form submission.</p>
    <p id="components" tabindex="-1" class="hidden target:block">Components: compose a form from labels, inputs and buttons.</p>
    <twig:NavMenu id="nav-menu-vertical-preview" orientation="vertical">
        <twig:NavMenu:Link href="#overview">Overview</twig:NavMenu:Link>
        <twig:NavMenu:Submenu label="Guides">
            <twig:NavMenu:Link href="#installation">Installation</twig:NavMenu:Link>
            <twig:NavMenu:Submenu label="Forms">
                <twig:NavMenu:Link href="#fields" :active="true">Fields</twig:NavMenu:Link>
            </twig:NavMenu:Submenu>
        </twig:NavMenu:Submenu>
        <twig:NavMenu:Submenu label="Reference">
            <twig:NavMenu:Link href="#components">Components</twig:NavMenu:Link>
        </twig:NavMenu:Submenu>
    </twig:NavMenu>
</div>
```

Vertical, the submenus open in place, indented under their button, and the same keys and closing rules apply; in a
drawer, Escape first closes the submenu holding the focus, then the drawer. Render the items once in a template of
their own and include them in both menus, each `NavMenu` with its own `id`, so no id is used twice:

For this example, install the [mobile-nav](../mobile-nav/README.md) and [navbar](../navbar/README.md) recipes.

```twig
<twig:Navbar>
    <twig:block name="menu">
        <twig:MobileNav>
            <twig:block name="header">…brand…</twig:block>
            <twig:NavMenu id="site-nav-mobile" orientation="vertical">{{ include('_site_nav.html.twig') }}</twig:NavMenu>
        </twig:MobileNav>
    </twig:block>
    <twig:block name="nav">
        <twig:NavMenu id="site-nav">{{ include('_site_nav.html.twig') }}</twig:NavMenu>
    </twig:block>
</twig:Navbar>
```

Marking the current link, giving the links their rendered `aria-current` back on disconnect and telling a link this
tab follows are the `navigation` recipe's module (`assets/lib/uxor-navigation.js`), which `ux:install
nav-menu` installs with it.

## API Reference

### `<twig:NavMenu>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | `'nav-menu'` | The prefix of the submenus' ids (`<id>-<submenu name>`): give each NavMenu of a page its own, and the same menu rendered twice (in the navbar and in a drawer) two of them. |
| `orientation` | `'horizontal'\|'vertical'` | `'horizontal'` | How the menu lays out: `horizontal`, a bar whose submenus open over the page under their button; `vertical`, a list whose submenus open in place, for a drawer. Any other value renders `horizontal`. |

| Block | Description |
| --- | --- |
| `content` | The menu: `NavMenu:Link`s and `NavMenu:Submenu`s, nested as deep as needed. |

### `<twig:NavMenu:Link>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `href` | `string` | _required_ | The link. A URL other than relative, http(s), mailto or tel renders `#`. |
| `route` | `string\|null` | `null` | A route name: the link is the current page when it is the current route (`app.current_route`). |
| `active` | `boolean\|null` | `null` | Forces the current-page state; when null, `route` or the controller (on the current URL) decide. |

| Block | Description |
| --- | --- |
| `content` | The link's label. |

### `<twig:NavMenu:Submenu>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `label` | `string` | _required_ | The button's label. |
| `name` | `string\|null` | `null` | The name in the submenu's id (`<parent id>-<name>`, lower-cased, spaces as `-`), unique among its siblings; defaults to the label. |

| Block | Description |
| --- | --- |
| `content` | The submenu's items: `NavMenu:Link`s and nested `NavMenu:Submenu`s. |
