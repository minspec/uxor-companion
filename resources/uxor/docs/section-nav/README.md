# Section nav

Vertical tabs that navigate: one link per page of a group of pages (settings, an account, a project), the current one marked, a column on large screens and a strip that scrolls sideways on small ones.

```twig {"preview":true}
<div data-turbo="false" class="w-full max-w-56">
    <p id="profile" tabindex="-1" class="hidden target:block">Profile: Alex Morgan.</p>
    <p id="notifications" tabindex="-1" class="hidden target:block">Notifications: order updates arrive by email.</p>
    <p id="billing" tabindex="-1" class="hidden target:block">Billing: the next invoice is due on 1 July.</p>
    <p id="security" tabindex="-1" class="hidden target:block">Security: two-factor authentication is enabled.</p>
    <twig:SectionNav label="Settings" orientation="vertical">
        <twig:SectionNav:Item href="#profile" :active="true">Profile</twig:SectionNav:Item>
        <twig:SectionNav:Item href="#notifications" :active="false">Notifications</twig:SectionNav:Item>
        <twig:SectionNav:Item href="#billing" :active="false">Billing</twig:SectionNav:Item>
        <twig:SectionNav:Item href="#security" :active="false">Security</twig:SectionNav:Item>
    </twig:SectionNav>
</div>
```

## Installation

```bash
php bin/console ux:install section-nav --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `navigation`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:SectionNav label="Settings">
    <twig:SectionNav:Item href="{{ path('app_settings_profile') }}" route="app_settings_profile">Profile</twig:SectionNav:Item>
    <twig:SectionNav:Item href="{{ path('app_settings_password') }}" route="app_settings_password">Password</twig:SectionNav:Item>
</twig:SectionNav>
```

The previews use native fragment navigation (`data-turbo="false"`) to show sample sections on this page. For application settings, link each item to its own route as shown above.
The `layouts` recipe's `settings.html.twig` renders one: fill its `settings_nav` block with `SectionNav:Item`s.

- **Links, not tabs.** Each section is its own page and each item a link, followed as a Turbo visit. The
  navigation is a `<nav>` landmark named by `label`, holding a list of links; the current one has
  `aria-current="page"`. It has no `tablist` role: tabs switch panels within a page, which is what the `tabs` recipe
  does (with `orientation="vertical"` for a vertical list).
- **Keyboard:** the links are in the Tab order, as in any navigation; Enter follows one. There are no arrow keys,
  which would make the links behave unlike every other link of the page.
- **Current section:** `route` marks the item when it is the current route, on the server; `:active` forces the
  state. An item given neither is marked by the controller when its link has the current URL's path, on every
  connect: use that when the navigation is inside a `data-turbo-permanent` element, whose markup Turbo keeps from the
  first page. A link to a fragment of the page (`#…`) is never marked from the URL.
- **Small screens:** with the default `orientation="responsive"`, the list is a row below the `lg` breakpoint that
  scrolls sideways when it does not fit, and a column from it. The controller scrolls the current section into the
  row's view on every connect. The links stay links: one tap to a section, opening one in a new tab works, and no
  script is needed to navigate. `vertical` is always a column and `horizontal` always a row.
- **Turbo:** each page renders its own navigation, so a visit, Back, Forward, a reload and the copy Turbo cached all
  show the section of the page shown.

### Always a row

```twig {"preview":true}
<div data-turbo="false" class="w-full max-w-xs">
    <p id="overview" tabindex="-1" class="hidden target:block">Project: storefront redesign.</p>
    <p id="members" tabindex="-1" class="hidden target:block">Members: Alex Morgan and Sam Lee.</p>
    <p id="integrations" tabindex="-1" class="hidden target:block">Integrations: no external services connected.</p>
    <p id="danger-zone" tabindex="-1" class="hidden target:block">Danger zone: archiving the project makes it read-only.</p>
    <twig:SectionNav label="Project" orientation="horizontal">
        <twig:SectionNav:Item href="#overview" :active="false">Overview</twig:SectionNav:Item>
        <twig:SectionNav:Item href="#members" :active="true">Members</twig:SectionNav:Item>
        <twig:SectionNav:Item href="#integrations" :active="false">Integrations</twig:SectionNav:Item>
        <twig:SectionNav:Item href="#danger-zone" :active="false">Danger zone</twig:SectionNav:Item>
    </twig:SectionNav>
</div>
```

Marking the current section and giving the links their rendered `aria-current` back on disconnect are the `navigation`
recipe's module (`assets/lib/uxor-navigation.js`), which `ux:install section-nav` installs with it.

## API Reference

### `<twig:SectionNav>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `label` | `string` | `'Sections'` | The accessible name of the navigation landmark. |
| `orientation` | `'responsive'\|'vertical'\|'horizontal'` | `'responsive'` | A strip that scrolls sideways below the `lg` breakpoint and a column from it, always a column, or always a strip. |

| Block | Description |
| --- | --- |
| `content` | The sections: one `SectionNav:Item` link per page. |

### `<twig:SectionNav:Item>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `href` | `string` | _required_ | The section's page. A URL other than relative, http(s), mailto or tel renders `#`. |
| `route` | `string\|null` | `null` | A route name: the item is the current section when it is the current route (`app.current_route`). |
| `active` | `boolean\|null` | `null` | Forces the current-section state; when null, `route` decides, or without `route` the controller (on the current URL's path). |

| Block | Description |
| --- | --- |
| `content` | The section's name. |
