# Reset Password

A password reset card rendering a Symfony form through the form theme, with an expired-token state and a link back to sign in.

```twig {"preview":true}
<div class="w-full max-w-md">
    <twig:ResetPasswordForm :form="form" loginHref="#" />
</div>
```

## Installation

```bash
php bin/console ux:install reset-password --kit=https://github.com/xormania/uxor:0.3.9
```

- **Recipes installed automatically:** `attributes`, `alert`, `button`, `card`, `form-theme`
- **Composer packages:** `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.5`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Pairs with [`forgot-password`](../forgot-password/README.md) inside `layouts/auth.html.twig`. `ResetPasswordForm` applies `form/uxor_layout.html.twig` directly to `form`.

```twig
{% extends 'layouts/auth.html.twig' %}

{% block title %}Reset password{% endblock %}
{% block content %}
    <twig:ResetPasswordForm
        :form="form"
        :invalidToken="tokenInvalid"
        :requestAgainHref="path('app_forgot_password')"
        :loginHref="path('app_login')"
    />
{% endblock %}
```

`requestAgainHref` and `loginHref` keep relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`.

## Examples

### Expired reset link

Set `:invalidToken="true"` with `requestAgainHref` when the token cannot be validated or has expired (`form` may be omitted).

```twig {"preview":true}
<div class="w-full max-w-md">
    <twig:ResetPasswordForm
        :invalidToken="true"
        requestAgainHref="#"
        loginHref="#"
    />
</div>
```

## API Reference

### `<twig:ResetPasswordForm>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `form` | `Symfony\Component\Form\FormView\|null` | `null` | The password reset form rendered through the `form-theme` recipe; optional when `invalidToken` is true. |
| `title` | `string` | `'Set a new password'` | The card title rendered as the page's `h1`. |
| `description` | `string` | `'Choose a strong password you have not used before on this account.'` | Supporting line shown below the title when the reset token is valid. |
| `submitLabel` | `string` | `'Reset password'` | Label of the submit button. |
| `invalidToken` | `boolean` | `false` | When true, hides the form and displays an invalid or expired token alert. |
| `invalidTokenMessage` | `string` | `'This password reset link is invalid or has expired. Request a new link to continue.'` | Message displayed inside the alert when `invalidToken` is true. |
| `requestAgainHref` | `string\|null` | `null` | Destination link to request a new reset email when `invalidToken` is true; a URL other than relative, http(s), mailto or tel renders `#`. |
| `requestAgainLabel` | `string` | `'Request a new link'` | Label of the button shown when `invalidToken` and `requestAgainHref` are set. |
| `feedback` | `string\|null` | `null` | Optional safe message shown above the form (for example password policy guidance). |
| `feedbackVariant` | `'brand'\|'danger'\|'warning'\|'success'` | `'danger'` | Visual style of the feedback alert. |
| `loginHref` | `string\|null` | `null` | Optional link back to the login page; a URL other than relative, http(s), mailto or tel renders `#`. |
| `loginLabel` | `string` | `'Back to sign in'` | Label of the link back to sign in. |
