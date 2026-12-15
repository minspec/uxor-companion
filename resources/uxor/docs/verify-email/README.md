# Verify Email

An email verification prompt card with target address, feedback alert, CSRF-protected resend POST form, cooldown disabled state, and sign-out option.

```twig {"preview":true}
<div class="w-full max-w-md">
    <twig:VerifyEmail
        email="bonnie@example.com"
        feedback="We just sent a fresh verification link."
        resendAction="#"
        resendToken="preview-only"
        changeEmailHref="#"
        logoutAction="#"
        logoutToken="preview-only"
    />
</div>
```

## Installation

```bash
php bin/console ux:install verify-email --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `alert`, `button`, `card`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Render inside `layouts/auth.html.twig` after registration or when an unverified user visits a protected route. Both resending and signing out submit native POST forms with CSRF tokens (with different default hidden input names: `resendTokenName = '_token'` vs `logoutTokenName = '_csrf_token'`). The logout form sets `data-turbo="false" data-turbo-prefetch="false"`, and its hidden input carries `data-controller="csrf-protection"` so Symfony 8.2 stateless `logout` tokens work out of the box. Pass `path('app_logout')` rather than `logout_path()` or `logout_url()` (which append `?_csrf_token=...` to the URL), and pass `feedback` as a controller variable rather than reading `app.flashes` (since `layouts/base.html.twig` already drains `app.flashes` into toasts).

```twig
{% extends 'layouts/auth.html.twig' %}

{% block title %}Verify your email{% endblock %}
{% block content %}
    <twig:VerifyEmail
        :email="app.user.email"
        :feedback="feedback"
        :resendAction="path('app_verify_email_resend')"
        :resendToken="csrf_token('verify-email-resend')"
        :resendDisabled="resendCooldownActive"
        resendDisabledReason="Wait 60 seconds before requesting another email."
        :logoutAction="path('app_logout')"
        :logoutToken="csrf_token('logout')"
    />
{% endblock %}
```

`changeEmailHref` keeps relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`. `resendAction` and `logoutAction` accept relative same-origin paths only (such as `path(...)`); rejecting or omitting a valid action or token omits both the form and its hidden token. When resending is unavailable or `:resendDisabled="true"`, the component renders a disabled button referencing `resendDisabledReason` via `aria-describedby`; when logout is unavailable, the sign-out button is omitted.

## API Reference

### `<twig:VerifyEmail>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `idPrefix` | `string` | _generated_ | Unique id prefix for disabled-reason descriptions when multiple instances exist. |
| `title` | `string` | `'Check your inbox'` | The card title rendered as the page's `h1`. |
| `email` | `string\|null` | `null` | The email address the verification link was sent to. |
| `description` | `string` | `'Click the verification link we sent to finish activating your account.'` | Instructions shown below the title. |
| `feedback` | `string\|null` | `null` | Optional safe feedback message (for example after resending or rate-limiting). |
| `feedbackVariant` | `'brand'\|'success'\|'warning'\|'danger'` | `'success'` | Visual style of the feedback alert. |
| `resendAction` | `string\|null` | `null` | Same-origin POST route to resend the verification email (relative path only, e.g. `path(...)`); requires `resendToken`. |
| `resendToken` | `string\|null` | `null` | CSRF token for the resend POST form. |
| `resendTokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in the resend POST form. |
| `resendLabel` | `string` | `'Resend verification email'` | Label of the resend submit button. |
| `resendDisabled` | `boolean` | `false` | Disables the resend action (for example during a cooldown window) and omits the form. |
| `resendDisabledReason` | `string` | `'Resending is temporarily unavailable. Wait a moment and try again.'` | Explanation referenced via `aria-describedby` when resending is unavailable. |
| `changeEmailHref` | `string\|null` | `null` | Optional link to update the account email address; a URL other than relative, http(s), mailto or tel renders `#`. |
| `changeEmailLabel` | `string` | `'Use a different email'` | Label of the `changeEmailHref` link. |
| `logoutAction` | `string\|null` | `null` | Optional same-origin POST logout route (relative path only, e.g. `path('app_logout')`); requires `logoutToken`. |
| `logoutToken` | `string\|null` | `null` | CSRF token for the logout POST form. |
| `logoutTokenName` | `string` | `'_csrf_token'` | Hidden CSRF input name submitted in the logout POST form. |
| `logoutLabel` | `string` | `'Sign out'` | Label of the sign-out submit button. |
