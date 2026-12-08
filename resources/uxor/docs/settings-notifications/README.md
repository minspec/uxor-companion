# Settings Notifications

A grouped notification-preferences card with accessible `Toggle` switches, CSRF-protected POST saving, and explicit read-only feedback.

```twig {"preview":true}
<div class="w-full max-w-xl">
    <twig:SettingsNotifications
        action="#"
        token="preview-only"
        :groups="[
            {
                title: 'Email updates',
                description: 'Messages sent to your primary account email.',
                items: [
                    {name: 'email_mentions', label: 'Mentions and comments', description: 'When someone mentions you on a project or order.', checked: true},
                    {name: 'email_deployments', label: 'Deployment alerts', description: 'Immediate notice when a production release fails.', checked: true},
                    {name: 'email_digest', label: 'Weekly summary', description: 'A Monday morning overview of team activity.', checked: false}
                ]
            },
            {
                title: 'Security',
                items: [
                    {name: 'security_signins', label: 'New device sign-ins', description: 'Alert when your account signs in from an unfamiliar browser.', checked: true}
                ]
            }
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install settings-notifications --kit=https://github.com/xormania/uxor:0.3.9
```

- **Recipes installed automatically:** `attributes`, `alert`, `button`, `card`, `toggle`
- **Composer packages:** `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.5`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Drops into `layouts/settings.html.twig` alongside [`settings-profile`](../settings-profile/README.md) and [`settings-password`](../settings-password/README.md). Checked switches submit their `name` and `value` (default `'1'`) in a native POST form with your CSRF `token`.

```twig
{% extends 'layouts/settings.html.twig' %}

{% block title %}Notifications{% endblock %}
{% block page_title %}Settings{% endblock %}
{% block settings_content %}
    <twig:SettingsNotifications
        :action="path('app_settings_notifications')"
        :token="csrf_token('settings-notifications')"
        :feedback="app.flashes('success')|first"
        :groups="notificationGroups"
    />
{% endblock %}
```

`action` accepts relative or `http(s)` URLs only. Omitting `action` or `token`, or passing `readOnly="true"`, disables all toggles and the save button with `readOnlyReason` linked via `aria-describedby`.

## API Reference

### `<twig:SettingsNotifications>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `idPrefix` | `string` | `'settings-notifications'` | Unique id prefix for inputs and disabled-reason descriptions. |
| `title` | `string` | `'Notifications'` | The card title rendered as an `h2`. |
| `description` | `string` | `'Choose which activity updates you want to receive.'` | Supporting explanation under the title. |
| `groups` | `array` | `[]` | Grouped preference rows: `[{title, description?, items: [{name, label, description?, checked?, disabled?, value?}]}]`. |
| `action` | `string\|null` | `null` | Same-origin POST route saving the preferences (relative or HTTP(S) only); requires `token`. |
| `token` | `string\|null` | `null` | CSRF token submitted with the POST form. |
| `tokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in the POST form. |
| `submitLabel` | `string` | `'Save preferences'` | Label of the save button. |
| `readOnly` | `boolean` | `false` | Disables all toggles and omits the submit form. |
| `readOnlyReason` | `string` | `'Notification preferences cannot be changed here.'` | Explanation referenced via `aria-describedby` when saving is unavailable. |
| `feedback` | `string\|null` | `null` | Optional safe feedback message shown in an `Alert` above the groups. |
| `feedbackVariant` | `'success'\|'danger'\|'warning'\|'info'` | `'success'` | Visual style of the feedback alert. |
