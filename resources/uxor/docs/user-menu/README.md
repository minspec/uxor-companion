# User Menu

An application shell account menu: avatar trigger, identity header, navigation links, and a CSRF-protected POST sign-out form inside a keyboard-navigable dropdown.

```twig {"preview":true}
<div class="flex min-h-72 w-full items-start justify-end pt-2">
    <twig:UserMenu
        id="preview-user-menu"
        name="Bonnie Green"
        email="bonnie@example.com"
        :open="true"
        :items="[
            {label: 'Profile', href: '#'},
            {label: 'Account settings', href: '#'},
            {label: 'Billing', href: '#'}
        ]"
        logoutAction="#"
        logoutToken="preview-only"
    />
</div>
```

## Installation

```bash
php bin/console ux:install user-menu --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `avatar`, `button`, `dropdown`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Place `UserMenu` in your `Navbar` actions slot (for example in `layouts/app.html.twig`). Pass `logoutAction` using your logout route (`path('app_logout')`, not `logout_path()` or `logout_url()` which append `?_csrf_token=...` to the URL) and `logoutToken` so sign-out runs through a native POST request with `data-turbo="false"`, `data-turbo-prefetch="false"`, and Symfony's `csrf-protection` Stimulus controller on the hidden token input (so default Symfony 8.2 stateless `logout` tokens work alongside session-bound tokens).

```twig
<twig:UserMenu
    id="app-user-menu"
    :name="app.user.name"
    :email="app.user.email"
    :items="[
        {label: 'Profile', href: path('app_settings_profile')},
        {label: 'Settings', href: path('app_settings')}
    ]"
    :logoutAction="path('app_logout')"
    :logoutToken="csrf_token('logout')"
/>
```

Add custom grouped items (including items with icons) through the default `content` block using `<twig:Dropdown:Group>` and `<twig:Dropdown:Item>`.

`items[].href` keeps relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`. `logoutAction` accepts relative same-origin paths only (such as `path('app_logout')`); rejecting or omitting `logoutAction` or `logoutToken` omits both the sign-out form and hidden token.

## API Reference

### `<twig:UserMenu>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _generated_ | Unique id for the dropdown menu; pass a stable id inside Live Components or Turbo Frames. |
| `name` | `string` | _required_ | Display name of the signed-in user; also used for avatar initials when `avatarSrc` is omitted. |
| `email` | `string\|null` | `null` | Optional email address or secondary line shown in the menu header. |
| `avatarSrc` | `string\|null` | `null` | Optional avatar image URL; guarded by `Avatar:Image` (relative or HTTP(S) only). |
| `placement` | `'bottom'\|'top'\|'left'\|'right'\|'bottom-start'\|'bottom-end'\|'top-start'\|'top-end'\|'left-start'\|'left-end'\|'right-start'\|'right-end'` | `'bottom-end'` | Placement of the dropdown relative to the trigger. |
| `open` | `boolean` | `false` | Whether the menu renders open initially. |
| `items` | `array` | `[]` | Navigation menu items: `[{label, href}]`. Each `href` keeps relative, http(s), mailto or tel URLs, else `#`. |
| `logoutAction` | `string\|null` | `null` | Same-origin POST logout route (relative path only, e.g. `path('app_logout')`); requires `logoutToken` to render the sign-out form. |
| `logoutToken` | `string\|null` | `null` | CSRF token for the logout POST form. |
| `logoutTokenName` | `string` | `'_csrf_token'` | Hidden CSRF input name submitted in the logout POST form. |
| `logoutLabel` | `string` | `'Sign out'` | Label of the sign-out submit item. |

| Block | Description |
| --- | --- |
| `content` | Optional extra `Dropdown:Group` sections rendered between `items` and the sign-out form. |
