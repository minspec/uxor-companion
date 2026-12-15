# Billing Overview

A subscription and billing settings screen combining current plan summary, accessible quota meters (`Progress` with `role="meter"`), portal actions, and an invoice history table.

```twig {"preview":true}
<div class="w-full max-w-3xl">
    <twig:BillingOverview
        planName="Team"
        planStatus="Active"
        planStatusVariant="success"
        planPrice="$49 / month"
        renewalNote="Renews on 1 April 2026 · Visa ending in 4242"
        manageHref="#"
        upgradeHref="#"
        :usage="[
            {label: 'Team seats', used: '8', limit: '10 seats', percent: 80, variant: 'brand'},
            {label: 'Monthly API requests', used: '420k', limit: '500k requests', percent: 84, variant: 'warning'}
        ]"
        :invoices="[
            {number: 'INV-2026-003', date: '1 Mar 2026', amount: '$49.00', status: 'Paid', statusVariant: 'success', downloadHref: '#'},
            {number: 'INV-2026-002', date: '1 Feb 2026', amount: '$49.00', status: 'Paid', statusVariant: 'success', downloadHref: '#'},
            {number: 'INV-2026-001', date: '1 Jan 2026', amount: '$49.00', status: 'Paid', statusVariant: 'success', downloadHref: '#'}
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install billing-overview --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `badge`, `button`, `card`, `empty-state`, `progress`, `table`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Drops into `layouts/settings.html.twig` alongside [`settings-profile`](../settings-profile/README.md) and [`team-members`](../team-members/README.md). `manageHref`, `upgradeHref`, and each invoice's `downloadHref` keep relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`.

```twig
{% extends 'layouts/settings.html.twig' %}

{% block title %}Billing{% endblock %}
{% block page_title %}Settings{% endblock %}
{% block settings_content %}
    <twig:BillingOverview
        :planName="subscription.planName"
        :planStatus="subscription.statusLabel"
        :planPrice="subscription.formattedPrice"
        :renewalNote="subscription.renewalSummary"
        :manageHref="path('app_billing_portal')"
        :upgradeHref="path('app_pricing')"
        :usage="usageMeters"
        :invoices="invoices"
    />
{% endblock %}
```

## API Reference

### `<twig:BillingOverview>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | `'Current plan'` | Heading of the current-plan card rendered as an `h2`. |
| `planName` | `string` | `'Team'` | Name of the active subscription plan. |
| `planStatus` | `string\|null` | `'Active'` | Optional status badge text (for example `Active` or `Trialing`). |
| `planStatusVariant` | `'brand'\|'gray'\|'danger'\|'success'\|'warning'` | `'success'` | Color variant of the plan status badge. |
| `planPrice` | `string\|null` | `null` | Formatted recurring price string (for example `$49 / month`). |
| `renewalNote` | `string\|null` | `null` | Billing cycle or next-renewal summary line. |
| `manageHref` | `string\|null` | `null` | Optional destination link for the billing portal (Stripe/Paddle customer portal); a URL other than relative, http(s), mailto or tel renders `#`. |
| `manageLabel` | `string` | `'Manage billing'` | Label of the `manageHref` button. |
| `upgradeHref` | `string\|null` | `null` | Optional destination link to upgrade or switch plans; a URL other than relative, http(s), mailto or tel renders `#`. |
| `upgradeLabel` | `string` | `'Change plan'` | Label of the `upgradeHref` button. |
| `usage` | `array` | `[]` | Usage quota meters: `[{label, used, limit, percent, variant?}]`. |
| `invoicesTitle` | `string` | `'Invoice history'` | Heading of the invoice history card rendered as an `h2`. |
| `invoices` | `array` | `[]` | Past invoices: `[{number, date, amount, status, statusVariant?, downloadHref?}]`. |
| `emptyInvoicesTitle` | `string` | `'No invoices yet'` | Headline shown when `invoices` is empty. |
| `emptyInvoicesDescription` | `string` | `'Invoices will appear here after your first billing cycle.'` | Supporting line shown when `invoices` is empty. |
