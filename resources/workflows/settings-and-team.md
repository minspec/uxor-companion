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

Extend `layouts/settings.html.twig` in `templates/settings/base.html.twig` and declare your `SectionNav` items once (`SectionNav` automatically marks `aria-current="page"` on the active route across Turbo visits):

```twig
{% extends 'layouts/settings.html.twig' %}

{% block page_title %}Settings{% endblock %}
{% block settings_nav %}
    <twig:SectionNav label="Settings sections">
        <twig:SectionNav:Item :href="path('app_settings_profile')">Profile</twig:SectionNav:Item>
        <twig:SectionNav:Item :href="path('app_settings_password')">Password</twig:SectionNav:Item>
        <twig:SectionNav:Item :href="path('app_settings_notifications')">Notifications</twig:SectionNav:Item>
        <twig:SectionNav:Item :href="path('app_settings_team')">Team</twig:SectionNav:Item>
        <twig:SectionNav:Item :href="path('app_settings_tokens')">API tokens</twig:SectionNav:Item>
        <twig:SectionNav:Item :href="path('app_settings_billing')">Billing</twig:SectionNav:Item>
    </twig:SectionNav>
{% endblock %}
```

## Security and mutation conventions

- Every mutating settings block (`SettingsNotifications`, `ConnectedAccounts`, `TeamMembers`, `ApiTokens`, `DangerZone`) submits a native CSRF-protected POST form and fails closed (disabling the button with `aria-describedby` and omitting the form/token) when an action route or token is absent or unauthorized.
- For `ApiTokens`, flash the plaintext secret once into `createdToken` immediately after generation so `<twig:CopyButton>` can copy it, and store only a cryptographic hash plus display prefix in your database.
- Enforce last-owner (`TeamMembers` `cannotRemove`) and last-sign-in-method (`ConnectedAccounts` `cannotRemove`) rules on the server as well as in the UI.
