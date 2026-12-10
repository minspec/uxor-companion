# Application shell and dashboard home

This workflow connects UXor's `layouts` shell with navbar account/notification chrome, `Cmd+K` quick navigation, onboarding progress, and a dashboard home screen.

Read this guide through `uxor://workflow/app-shell-dashboard` or `vendor/bin/uxor workflow app-shell-dashboard`.

## Recipes to install

Use `uxor_plan` (or `vendor/bin/uxor plan layouts dashboard-home onboarding-checklist user-menu notification-center command-palette`) to get the exact pinned `ux:install`, Composer, importmap, and `ux:icons:lock` commands for your project.

| Screen part | Recipe | Twig component |
| --- | --- | --- |
| App shell (sidebar, navbar, mobile drawer, toast region) | `layouts` | `{% extends 'layouts/app.html.twig' %}` |
| Navbar account menu (with CSRF POST sign-out) | `user-menu` | `<twig:UserMenu>` |
| Navbar notifications popover (with unread indicator) | `notification-center` | `<twig:NotificationCenter>` |
| Global `Cmd+K` / `Ctrl+K` quick search | `command-palette` | `<twig:CommandPalette>` |
| Getting-started progress card | `onboarding-checklist` | `<twig:OnboardingChecklist>` |
| KPI cards, channel meters, activity, and recent table | `dashboard-home` | `<twig:DashboardHome>` |

## Wire the shared app layout

Extend `layouts/app.html.twig` in your own `templates/app/base.html.twig` once, placing `CommandPalette` in `navbar_search` and `NotificationCenter` + `UserMenu` in `navbar_actions` with stable IDs:

```twig
{% extends 'layouts/app.html.twig' %}

{% block navbar_search %}
    <twig:CommandPalette id="app-command-palette">
        <twig:block name="trigger">
            <twig:Button variant="outline" size="sm" {{ ...palette_trigger_attrs }}>
                Search <twig:Kbd>⌘K</twig:Kbd>
            </twig:Button>
        </twig:block>
        <twig:CommandPalette:Group heading="Navigate">
            <twig:CommandPalette:Item :href="path('app_dashboard')">Dashboard</twig:CommandPalette:Item>
            <twig:CommandPalette:Item :href="path('app_settings_profile')">Settings</twig:CommandPalette:Item>
        </twig:CommandPalette:Group>
    </twig:CommandPalette>
{% endblock %}

{% block navbar_actions %}
    <twig:NotificationCenter
        id="app-notifications"
        :items="app_notifications"
        :markAllReadAction="path('app_notifications_read_all')"
        :markAllReadToken="csrf_token('notifications-read-all')"
        :viewAllHref="path('app_notifications_index')"
    />

    <twig:UserMenu
        id="app-user-menu"
        :name="app.user.name"
        :email="app.user.email"
        :items="[
            {label: 'Profile', href: path('app_settings_profile')},
            {label: 'Billing', href: path('app_settings_billing')}
        ]"
        :logoutAction="path('app_logout')"
        :logoutToken="csrf_token('logout')"
    />
{% endblock %}
```

Pass a same-origin relative route (`path('app_logout')`) to `logoutAction` rather than `logout_path()` or `logout_url()`, which append the CSRF token to the URL query string; `UserMenu` submits the sign-out POST form with `data-turbo="false"`, `data-turbo-prefetch="false"`, and `data-controller="csrf-protection"` for stateless logout tokens.

## Render the dashboard home

Leave `page_title` empty when using `DashboardHome`, because `DashboardHome` renders its own `PageHeader` (`h1`):

```twig
{% extends 'app/base.html.twig' %}

{% block title %}Dashboard{% endblock %}
{% block content %}
    <div class="space-y-6">
        {% if showOnboarding %}
            <twig:OnboardingChecklist
                :steps="onboardingSteps"
                :dismissAction="path('app_onboarding_dismiss')"
                :dismissToken="csrf_token('onboarding-dismiss')"
            />
        {% endif %}

        <twig:DashboardHome :stats="stats" :channels="channels" :activity="activity" :orders="recentOrders" />
    </div>
{% endblock %}
```

## Verify

1. Confirm `uxor_doctor` (`--all-installed`) reports zero failed checks for runtime dependencies, controllers, and stylesheets.
2. Verify `Cmd+K`/`Ctrl+K`, `NotificationCenter`, and `UserMenu` open, close cleanly on Escape and Turbo navigation (never cached open on Back), and pass strict CSP with zero console errors.
