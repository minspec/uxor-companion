# Settings Password

A password-change settings card rendering a Symfony form through the form theme, built to drop into `layouts/settings.html.twig`.

```twig {"preview":true}
<div class="w-full max-w-xl">
    <twig:SettingsPassword
        :form="form"
        helperNote="Use at least 12 characters. Updating your password signs out other active sessions."
    />
</div>
```

## Installation

```bash
php bin/console ux:install settings-password --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `alert`, `button`, `card`, `form-theme`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Matches [`settings-profile`](../settings-profile/README.md) and [`connected-accounts`](../connected-accounts/README.md) inside `layouts/settings.html.twig`. `SettingsPassword` applies `form/uxor_layout.html.twig` directly to `form`. Return HTTP `422 Unprocessable Entity` from your controller when a submitted form is invalid so Turbo Drive renders validation errors inline, and pass `feedback` as a controller variable rather than reading `app.flashes` (since `layouts/base.html.twig` already drains `app.flashes` into toasts).

```twig
{% extends 'layouts/settings.html.twig' %}

{% block title %}Password{% endblock %}
{% block page_title %}Settings{% endblock %}
{% block settings_content %}
    <twig:SettingsPassword
        :form="form"
        :feedback="feedback"
    />
{% endblock %}
```

## API Reference

### `<twig:SettingsPassword>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `form` | `Symfony\Component\Form\FormView` | _required_ | The change-password form rendered through the `form-theme` recipe. |
| `title` | `string` | `'Password'` | The card title rendered as an `h2`. |
| `description` | `string` | `'Update your password regularly to keep your account secure.'` | Supporting explanation under the title. |
| `helperNote` | `string\|null` | `null` | Optional guidance displayed above the submit button. |
| `submitLabel` | `string` | `'Update password'` | Label of the submit button. |
| `feedback` | `string\|null` | `null` | Optional safe feedback message shown in an `Alert` above the form. |
| `feedbackVariant` | `'brand'\|'success'\|'danger'\|'warning'` | `'success'` | Visual style of the feedback alert. |
