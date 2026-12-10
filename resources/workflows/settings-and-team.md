# Account, team, API tokens, and billing settings

This workflow assembles a multi-section account and workspace settings area on `layouts/settings.html.twig` with `SectionNav` navigation and UXor's settings blocks.

Read this guide through `uxor://workflow/settings-and-team` or `vendor/bin/uxor workflow settings-and-team`.

## Recipes to install

Run `uxor_plan` with the settings blocks your application needs:

| Settings section | Recipe | Twig component |
| --- | --- | --- |
| Settings shell + `SectionNav` | `layouts` | `{% extends 'layouts/settings.html.twig' %}` |
| Profile avatar & details | `settings-profile` | `<twig:SettingsProfile>` |
| Password change | `settings-password` | `<twig:SettingsPassword>` |
| Notification preferences (`Toggle` groups) | `settings-notifications` | `<twig:SettingsNotifications>` |
| OAuth account connections | `connected-accounts` | `<twig:ConnectedAccounts>` |
| Workspace members & invites | `team-members` | `<twig:TeamMembers>` |
| Personal / workspace API tokens | `settings-api-tokens` | `<twig:ApiTokens>` |
| Subscription plan, quota meters & invoices | `billing-overview` | `<twig:BillingOverview>` |
| Account / workspace deletion | `danger-zone` | `<twig:DangerZone>` |

## Shared settings base template

Extend `layouts/settings.html.twig` in `templates/settings/base.html.twig` and supply only `<twig:SectionNav:Item>` children in `{% block settings_nav %}` (`layouts/settings.html.twig` already wraps that block inside `<twig:SectionNav>`, which automatically marks `aria-current="page"` on the active route across Turbo visits):

```twig
{% extends 'layouts/settings.html.twig' %}

{% block page_title %}Settings{% endblock %}
{% block settings_nav_label %}Settings sections{% endblock %}
{% block settings_nav %}
    <twig:SectionNav:Item :href="path('app_settings_profile')">Profile</twig:SectionNav:Item>
    <twig:SectionNav:Item :href="path('app_settings_password')">Password</twig:SectionNav:Item>
    <twig:SectionNav:Item :href="path('app_settings_notifications')">Notifications</twig:SectionNav:Item>
    <twig:SectionNav:Item :href="path('app_settings_team')">Team</twig:SectionNav:Item>
    <twig:SectionNav:Item :href="path('app_settings_tokens')">API tokens</twig:SectionNav:Item>
    <twig:SectionNav:Item :href="path('app_settings_billing')">Billing</twig:SectionNav:Item>
{% endblock %}
```

## Security and mutation conventions

- Every mutating settings block (`SettingsNotifications`, `ConnectedAccounts`, `TeamMembers`, `ApiTokens`, `DangerZone`) validates POST actions as same-origin relative paths (`path(...)`) and omits both `<form>` and hidden CSRF token when an action or token is absent, rejected, or unauthorized (`DangerZone`, `ConnectedAccounts`, `ApiTokens` row revocation, and `TeamMembers` member removal render disabled buttons linked via `aria-describedby`; `ApiTokens` creation and `TeamMembers` invite/cancel-invite omit the form entirely).
- For `ApiTokens`, never put a newly created plaintext token into Symfony's flash bag (`layouts/base.html.twig` drains `app.flashes` into toasts). Pop it once from a dedicated single-use session attribute in your controller, return `Cache-Control: no-store` and `<meta name="turbo-cache-control" content="no-cache">` in `{% block head %}`, and pass it into `createdToken` (which `ApiTokens` renders inside a `data-controller="uxor-ephemeral"` container copied via `<twig:CopyButton :target="..." />`, never `value=`, clearing across Turbo Drive, promoted frames, and native bfcache). Store only a cryptographic hash plus display prefix in your database.
- Pass inline `feedback` messages as controller variables rather than reading `app.flashes` inside templates extending `layouts/*`.
- Enforce last-owner (`TeamMembers` `cannotRemove`) and last-sign-in-method (`ConnectedAccounts` `cannotRemove`) rules on the server as well as in the UI.
