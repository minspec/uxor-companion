# Dashboard Home

A dashboard home: page header, key figures, two cards and a table of recent orders.

```twig {"preview":true}
<div class="w-full">
    <twig:DashboardHome />
</div>
```

## Installation

```bash
php bin/console ux:install dashboard-home --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `layouts`, `page-header`, `stat-card`, `card`, `progress`, `table`, `badge`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Without props, it shows sample data. Installing it also installs the `layouts` recipe, so a route and a template are all you need to see it:

```php
// src/Controller/DashboardController.php
#[Route('/', name: 'app_home')]
public function index(): Response
{
    return $this->render('dashboard/index.html.twig');
}
```

```twig
{# templates/dashboard/index.html.twig #}
{% extends 'layouts/app.html.twig' %}

{% block title %}Dashboard{% endblock %}
{% block content %}
    <twig:DashboardHome />
{% endblock %}
```

`DashboardHome` renders its own page header from its `title` and `description` props: leave the layout's `page_title` block empty, or the page shows two headers.

Then pass your own data. Each prop is a list of arrays, and text values are shown as given, so format them first:

- `stats`: `{label, value, trend, change, period}`, as for `StatCard`; the cards take three columns once the block is
  42rem wide (a container query: the room beside a sidebar counts, not the screen), their values a step smaller in a
  narrow column;
- `channels`: `{label, value}`, the value from 0 to 100;
- `activity`: `{text, time}`;
- `idPrefix`: DOM id prefix for order rows and change-cue keys (`dashboard-home` by default). Set a distinct prefix when rendering more than one dashboard on the same page.
- `orders`: `{id, customer, status, total}`, the status `paid`, `pending` or `refunded`, plus optional `key`, `revision` and `changed`. Pass an explicit, stable, case-preserving `key` (matching `[A-Za-z0-9][A-Za-z0-9_-]*`) to give each row a scoped DOM id (`#<idPrefix>-order-<key>`, for example `#dashboard-home-order-1041`) that stays stable across re-sorting; rows without a valid `key` emit no row `id`. Pass both `key` and `revision` (plus `changed: true` on a newly streamed replacement) to opt the status badge into the `turbo` recipe's [`uxor-change-cue`](../turbo/README.md#opt-in-change-cue-uxor-change-cue) when a single meaningful update arrives (such as order `#1041` moving from `pending` to `paid`) while unchanged or duplicate deliveries stay quiet.

For example:

```twig
<twig:DashboardHome
    :stats="[{label: 'Revenue', value: '$' ~ revenue|number_format, trend: 'up', change: '12%', period: 'vs last month'}]"
    :channels="channels"
    :activity="activity"
    :orders="orders"
>
    <twig:block name="actions"><twig:Button as="a" href="{{ path('app_report') }}">Download report</twig:Button></twig:block>
</twig:DashboardHome>
```

## API Reference

### `<twig:DashboardHome>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | `'Dashboard'` | The page title, the page's `h1`. |
| `description` | `string\|null` | `'An overview of the last 30 days.'` | A line under the title. |
| `stats` | `array<int,array<string,string>>` | `[{label: 'Revenue', value: '$48,250', trend: 'up', change: '12%', period: 'vs last month'}, {label: 'Orders', value: '1,284', trend: 'up', change: '4.1%', period: 'vs last month'}, {label: 'Refunds', value: '$1,920', trend: 'down', change: '3.4%', period: 'vs last month'}]` | The key figures: `{label, value, trend: 'up'\|'down'\|null, change, period}`. |
| `channels` | `array<int,array<string,string\|int>>` | `[{label: 'Online store', value: 64}, {label: 'Marketplaces', value: 23}, {label: 'Retail', value: 13}]` | The bars of the "Sales by channel" card: `{label, value}` with a value from 0 to 100. |
| `activity` | `array<int,array<string,string>>` | `[{text: 'Order #1042 shipped to Lyon', time: '2 h ago'}, {text: 'New customer: Ada Lovelace', time: '5 h ago'}, {text: 'Refund issued for order #1031', time: 'Yesterday'}]` | The "Recent activity" entries: `{text, time}`. |
| `idPrefix` | `string` | `'dashboard-home'` | DOM id prefix for order rows and change-cue keys when multiple dashboards appear on the same page. |
| `orders` | `array<int,array<string,string\|int\|bool>>` | `[{key: '1042', id: '#1042', customer: 'Bonnie Green', status: 'paid', total: '$320.00'}, {key: '1041', id: '#1041', customer: 'Jese Leos', status: 'pending', total: '$84.50'}, {key: '1040', id: '#1040', customer: 'Thomas Lean', status: 'paid', total: '$1,200.00'}, {key: '1039', id: '#1039', customer: 'Lana Byrd', status: 'refunded', total: '$45.00'}]` | The "Recent orders" table rows: `{id, customer, status: 'paid'\|'pending'\|'refunded', total, key?, revision?, changed?}`. |

| Block | Description |
| --- | --- |
| `actions` | Buttons on the right of the page header. |
