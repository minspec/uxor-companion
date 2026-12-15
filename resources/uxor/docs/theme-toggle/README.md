# Theme Toggle

A button switching between the light and dark themes, remembered in `localStorage` and following the system preference until the user chooses.

```twig {"preview":true}
<twig:ThemeToggle />
```

## Installation

```bash
php bin/console ux:install theme-toggle --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:ThemeToggle label="Toggle dark mode" storageKey="theme" />
```

### No flash on load

Add this snippet to `<head>`, before any stylesheet, so the theme is set before the first paint (the controller only connects after the page has rendered). The `layouts` recipe's `base.html.twig` already has it. If you change `storageKey`, change `'theme'` in the snippet too:

```html
<script>
    try {
        const theme = localStorage.getItem('theme');
        document.documentElement.classList.toggle('dark', 'dark' === theme || ('light' !== theme && matchMedia('(prefers-color-scheme: dark)').matches));
    } catch (e) {}
</script>
```

Under a Content Security Policy that restricts scripts, give the script the page's nonce: `<script nonce="…">`,
for example `<script nonce="{{ csp_nonce('script') }}">` with NelmioSecurityBundle. Browsers ignore
`'unsafe-inline'` in a policy that has a nonce. The `layouts` recipe prints its `csp_script_nonce` there (see its
README).

Turbo Drive keeps the `<html>` element between visits, so the theme persists across navigations; the controller reconnects on every page and keeps `aria-pressed` in sync.

## API Reference

### `<twig:ThemeToggle>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `label` | `string` | `'Toggle dark mode'` | The accessible name of the button. |
| `storageKey` | `string` | `'theme'` | The localStorage key the choice is saved under, the same as in the no-flash snippet. |

| Block | Description |
| --- | --- |
| `light_icon` | The icon shown in the light theme, a moon by default. |
| `dark_icon` | The icon shown in the dark theme, a sun by default. |
