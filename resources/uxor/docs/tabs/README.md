# Tabs

Tabs switch between panels on the same page. Use the arrow keys to move between tabs.

```twig {"preview":true}
<twig:Tabs defaultValue="profile" class="max-w-xl w-full">
    <twig:Tabs:List>
        <twig:Tabs:Trigger value="profile">Profile</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="dashboard">Dashboard</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="settings">Settings</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="contact">Contact</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="disabled" disabled>Disabled</twig:Tabs:Trigger>
    </twig:Tabs:List>
    <twig:Tabs:Content value="profile">
        <div class="p-4 bg-neutral-secondary text-body rounded-base w-full">
            <p class="text-sm text-body">This is placeholder content for the <strong class="font-medium text-heading">Profile tab</strong>. Selecting another tab switches the visible panel and updates ARIA state and keyboard focus.</p>
        </div>
    </twig:Tabs:Content>
    <twig:Tabs:Content value="dashboard">
        <div class="p-4 bg-neutral-secondary text-body rounded-base w-full">
            <p class="text-sm text-body">This is placeholder content for the <strong class="font-medium text-heading">Dashboard tab</strong>. Selecting another tab switches the visible panel and updates ARIA state and keyboard focus.</p>
        </div>
    </twig:Tabs:Content>
    <twig:Tabs:Content value="settings">
        <div class="p-4 bg-neutral-secondary text-body rounded-base w-full">
            <p class="text-sm text-body">This is placeholder content for the <strong class="font-medium text-heading">Settings tab</strong>. Selecting another tab switches the visible panel and updates ARIA state and keyboard focus.</p>
        </div>
    </twig:Tabs:Content>
    <twig:Tabs:Content value="contact">
        <div class="p-4 bg-neutral-secondary text-body rounded-base w-full">
            <p class="text-sm text-body">This is placeholder content for the <strong class="font-medium text-heading">Contact tab</strong>. Selecting another tab switches the visible panel and updates ARIA state and keyboard focus.</p>
        </div>
    </twig:Tabs:Content>
</twig:Tabs>
```

## Installation

```bash
php bin/console ux:install tabs --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Tabs defaultValue="account" class="w-[400px]">
    <twig:Tabs:List>
        <twig:Tabs:Trigger value="account">Account</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="password">Password</twig:Tabs:Trigger>
    </twig:Tabs:List>
    <twig:Tabs:Content value="account">Make changes to your account here.</twig:Tabs:Content>
    <twig:Tabs:Content value="password">Change your password here.</twig:Tabs:Content>
</twig:Tabs>
```

- **Tabs switch panels within the page.** For a group of pages, each with its own URL (settings sections), use
  the `section-nav` recipe: links with `aria-current="page"`, not tabs.
- **Keyboard,** as the WAI-ARIA tabs pattern describes it: the selected tab is the list's one Tab stop, and Tab
  moves on to its panel, a Tab stop of its own (`tabindex="0"`, so a panel of plain text is reachable); the selected tab
  disabled in place, by a Live re-render, hands the selection and the Tab stop on to the first enabled tab. In a horizontal list Left and Right select the previous and next tab, in a vertical one
  (`orientation="vertical"`, which also sets `aria-orientation` on the list) Up and Down; both wrap around, and Home
  and End select the first and last. Disabled tabs are skipped.
- **Ids:** each tab is `<idPrefix>-<value>` and its panel `<idPrefix>-<value>-description`. Give each `Tabs` of a
  page its own `idPrefix` when their values repeat.
- **Turbo:** the selected tab is kept in the element's `data-uxor-tabs-active-tab-value`, so Back shows the copy Turbo
  cached with the tab that was selected. A new visit or a reload starts from `defaultValue`: render the tab to
  select from the request (`defaultValue="{{ app.request.query.get('tab', 'account') }}"`, checked against your
  values) when it must be linkable.
- Selecting a tab shows its panel immediately and fades it to full opacity over 100 ms by default. The trigger transitions its
  text, background and border colors. With reduced motion, both changes are immediate.

## Examples

### Tabs with underline

Use this alternative tabs component style with an underline instead of a background when hovering and being active on a certain page.

```twig {"preview":true}
<twig:Tabs defaultValue="dashboard" class="max-w-[800px] w-full">
    <twig:Tabs:List variant="line">
        <twig:Tabs:Trigger value="profile">Profile</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="dashboard">Dashboard</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="settings">Settings</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="contacts">Contacts</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="disabled" disabled>Disabled</twig:Tabs:Trigger>
    </twig:Tabs:List>
</twig:Tabs>
```

### Tabs with icons

This is an example of the tabs component where you can also use a SVG powered icon to complement the text within the navigational tabs.

For this example, install Symfony UX Icons with `composer require symfony/ux-icons:^3.9`.

```twig {"preview":true}
<twig:Tabs defaultValue="dashboard" class="max-w-[800px] w-full">
    <twig:Tabs:List variant="line">
        <twig:Tabs:Trigger value="profile">
            <twig:ux:icon name="lucide:circle-user" class="size-4 me-2" aria-hidden="true"/>
            Profile
        </twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="dashboard">
            <twig:ux:icon name="lucide:layout-grid" class="size-4 me-2" aria-hidden="true"/>
            Dashboard
        </twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="settings">
            <twig:ux:icon name="lucide:sliders-vertical" class="size-4 me-2" aria-hidden="true"/>
            Settings
        </twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="contacts">
            <twig:ux:icon name="lucide:headset" class="size-4 me-2" aria-hidden="true"/>
            Contacts
        </twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="disabled" disabled>
            Disabled
        </twig:Tabs:Trigger>
    </twig:Tabs:List>
</twig:Tabs>
```

### Pills tabs

If you want to use pills as a style for the tabs component you can do so by using this example.

```twig {"preview":true}
<twig:Tabs defaultValue="dashboard" class="max-w-[800px] w-full">
    <twig:Tabs:List variant="pill">
        <twig:Tabs:Trigger value="profile">Profile</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="dashboard">Dashboard</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="settings">Settings</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="contacts">Contacts</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="disabled" disabled>Disabled</twig:Tabs:Trigger>
    </twig:Tabs:List>
</twig:Tabs>
```

### Vertical

Use this example to show a vertically aligned set of tabs on the left side of the page. Up and Down move between the tabs.

```twig {"preview":true}
<twig:Tabs defaultValue="profile" orientation="vertical" class="max-w-xl w-full">
    <twig:Tabs:List variant="pill">
        <twig:Tabs:Trigger value="profile">Profile</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="dashboard">Dashboard</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="settings">Settings</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="contact">Contact</twig:Tabs:Trigger>
        <twig:Tabs:Trigger value="disabled" disabled>Disabled</twig:Tabs:Trigger>
    </twig:Tabs:List>
    <twig:Tabs:Content value="profile">
        <div class="p-6 bg-neutral-secondary text-body rounded-base w-full h-full">
            <h3 class="text-lg font-semibold text-heading mb-4">Profile Tab</h3>
            <p class="mb-2">This is placeholder content for the Profile tab. Selecting another tab switches the visible panel.</p>
            <p>The tabs controller updates panel visibility, ARIA attributes, and keyboard focus.</p>
        </div>
    </twig:Tabs:Content>
    <twig:Tabs:Content value="dashboard">
        <div class="p-6 bg-neutral-secondary text-body rounded-base w-full h-full">
            <h3 class="text-lg font-semibold text-heading mb-4">Dashboard Tab</h3>
        </div>
    </twig:Tabs:Content>
    <twig:Tabs:Content value="settings">
        <div class="p-6 bg-neutral-secondary text-body rounded-base w-full h-full">
            <h3 class="text-lg font-semibold text-heading mb-4">Settings Tab</h3>
        </div>
    </twig:Tabs:Content>
    <twig:Tabs:Content value="contact">
        <div class="p-6 bg-neutral-secondary text-body rounded-base w-full h-full">
            <h3 class="text-lg font-semibold text-heading mb-4">Contact Tab</h3>
        </div>
    </twig:Tabs:Content>
</twig:Tabs>
```

## API Reference

### `<twig:Tabs>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `defaultValue` | `string` | `''` | Define the open Tabs at initial rendering. |
| `orientation` | `'horizontal'\|'vertical'` | `'horizontal'` | Define the visual orientation. |
| `idPrefix` | `string` | `'tab'` | The prefix of the tabs' and panels' ids (`<idPrefix>-<value>`); give each Tabs of a page its own when their values repeat. |

| Block | Description |
| --- | --- |
| `content` | The default block. |

### `<twig:Tabs:Content>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `value` | `string` | _required_ | Unique suffix identifier for generating Tabs internal IDs. |

| Block | Description |
| --- | --- |
| `content` | The default block. |

### `<twig:Tabs:List>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `variant` | `'default'\|'line'\|'pill'` | `'default'` | The visual style variant. |

| Block | Description |
| --- | --- |
| `content` | The default block. |

### `<twig:Tabs:Trigger>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `value` | `string` | _required_ | Unique suffix identifier for generating Tabs internal IDs. |

| Block | Description |
| --- | --- |
| `content` | The default block. |
