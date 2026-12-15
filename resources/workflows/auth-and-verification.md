# Authentication, OAuth, and email verification

This workflow assembles complete authentication flows on `layouts/auth.html.twig` using UXor's form, OAuth, password-reset, and email-verification blocks.

Read this guide through `uxor://workflow/auth-and-verification` or `vendor/bin/uxor workflow auth-and-verification`.

## Recipes to install

Run `uxor_plan` for the screens your application needs:

| Flow step | Recipe | Twig component |
| --- | --- | --- |
| Centered auth layout | `layouts` | `{% extends 'layouts/auth.html.twig' %}` |
| Username or email + password sign-in | `login` | `<twig:LoginForm>` |
| OAuth provider buttons + optional password form | `social-login` (+ `oauth` backend) | `<twig:SocialLogin>` |
| Registration | `signup` | `<twig:SignupForm>` |
| Request password reset email | `forgot-password` | `<twig:ForgotPasswordForm>` |
| Set new password from reset token | `reset-password` | `<twig:ResetPasswordForm>` |
| Post-signup inbox verification prompt | `verify-email` | `<twig:VerifyEmail>` |

## First-run setup with a username

For a local account and a dashboard with no data yet, try this read-only plan in the application's PHP environment.

```sh
vendor/bin/uxor plan signup login form-theme empty-state --format=json
```

Check the plan for missing runtime packages, including `symfony/form`, `symfony/validator` and
`symfony/security-bundle`. Inspect the installed forms, firewall and user repository. For a new implementation
with MakerBundle, compare the output of `make:user` and `make:form` in a disposable checkout. Review the
editable fields and firewall changes. Exclude database IDs and stored password hashes from the form.

- **Setup.** `SignupForm` renders the supplied Symfony form fields in order. Use a username field with a
  Validator constraint requiring a visible character and a `RepeatedType` of `PasswordType` for confirmation.
- **Sign-in.** `LoginForm` accepts a `FormView`. For the recipe's `form_login` example, change `_username`
  to `TextType` with a Username label and `autocomplete="username"`. Keep the posted names and CSRF settings
  aligned with the firewall. Both blocks apply `form-theme` inside their templates.
- **Application rules.** Keep first-run routing and the single-account guarantee in the application.
  Use Symfony Security for sign-in and check how the repository persists password upgrades through
  `PasswordUpgraderInterface`. Show `EmptyState` until the dashboard has real content.

Test against a disposable database. A username made entirely of Unicode spaces and mismatched passwords
should each produce a 422 response with an error linked to the affected field. Verify that a stale setup form
cannot replace the first account, Back after sign-out keeps private content hidden, and a password upgrade
survives reloading the user from storage.

## Password reset flow (`forgot-password` + `reset-password`)

1. Render `<twig:ForgotPasswordForm :form="form" :sent="sent" :loginHref="path('app_login')" />` inside `layouts/auth.html.twig`. Always show the same neutral confirmation message whether or not an account matched the email address.
2. On the token link route, render `<twig:ResetPasswordForm :form="form" :invalidToken="tokenInvalid" :requestAgainHref="path('app_forgot_password')" :loginHref="path('app_login')" />`. When `invalidToken` is true, no password form renders and the user gets a direct link to request a fresh token.

## Email verification (`verify-email`)

```twig
{% extends 'layouts/auth.html.twig' %}

{% block title %}Verify your email{% endblock %}
{% block content %}
    <twig:VerifyEmail
        :email="app.user.email"
        :feedback="feedback"
        :resendAction="path('app_verify_email_resend')"
        :resendToken="csrf_token('verify-email-resend')"
        :resendDisabled="cooldownActive"
        resendDisabledReason="Wait 60 seconds before requesting another email."
        :logoutAction="path('app_logout')"
        :logoutToken="csrf_token('logout')"
    />
{% endblock %}
```

Pass `feedback` as a controller variable rather than reading `app.flashes` (since `layouts/base.html.twig` drains every key in `app.flashes` into toasts before `block content` renders), and pass a same-origin relative route (`path('app_logout')`) to `logoutAction` rather than `logout_path()` or `logout_url()`, which embed CSRF tokens in query strings. `VerifyEmail` submits the sign-out POST form with `data-turbo="false"`, `data-turbo-prefetch="false"`, and `data-controller="csrf-protection"`.

## Social login and OAuth security rules

- OAuth start links enforce `data-turbo="false"` and `data-turbo-prefetch="false"` so external provider handoffs never run through Turbo Drive.
- Never silently merge or connect an external OAuth identity by matching email alone; require explicit authenticated account linking (see `uxor://reference/oauth/README.md` and `connected-accounts`).
- Use HTTP `303 See Other` after successful auth/registration submits and `422` for validation failures.
