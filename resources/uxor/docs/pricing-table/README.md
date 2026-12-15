# Pricing Table

A responsive multi-tier pricing section with highlighted plan emphasis, feature checklists, guarded CTA links, and an optional header slot for billing-cycle controls.

For this example, install the [segmented-control](../segmented-control/README.md) recipe.

```twig {"preview":true}
<div class="w-full">
    <twig:PricingTable
        title="Plans that scale with your team"
        description="Start free and upgrade whenever your workspace needs more capacity."
        :plans="[
            {
                name: 'Starter',
                description: 'For solo developers and side projects.',
                price: '$0',
                period: '/month',
                features: ['Up to 3 projects', 'Community support', 'Daily backups'],
                ctaLabel: 'Start for free',
                ctaHref: '#'
            },
            {
                name: 'Team',
                description: 'For growing engineering teams shipping daily.',
                price: '$49',
                period: '/month',
                badge: 'Most popular',
                featured: true,
                features: ['Unlimited projects', 'Role-based team access', 'Priority email support', 'Audit logs (90 days)'],
                ctaLabel: 'Start 14-day trial',
                ctaHref: '#'
            },
            {
                name: 'Enterprise',
                description: 'Custom compliance and dedicated infrastructure.',
                price: '$199',
                period: '/month',
                features: ['SAML SSO & SCIM', 'Dedicated SLA', 'Custom retention policies', 'Dedicated account engineer'],
                ctaLabel: 'Contact sales',
                ctaHref: '#'
            }
        ]"
    >
        <twig:block name="header">
            <twig:SegmentedControl value="monthly" label="Billing period">
                <twig:SegmentedControl:Item value="monthly">Monthly</twig:SegmentedControl:Item>
                <twig:SegmentedControl:Item value="annual">Annual (save 20%)</twig:SegmentedControl:Item>
            </twig:SegmentedControl>
        </twig:block>
    </twig:PricingTable>
</div>
```

## Installation

```bash
php bin/console ux:install pricing-table --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `badge`, `button`, `card`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

`PricingTable` uses a container query (`@3xl:grid-cols-3` for three or more plans, `@2xl:grid-cols-2` for two plans) so cards stack automatically on narrow screens and inside sidebars. Each plan's `ctaHref` keeps relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`.

```twig
<twig:PricingTable
    title="Choose your plan"
    :plans="[
        {name: 'Starter', price: '$19', period: '/month', features: ['5 seats', 'Email support'], ctaLabel: 'Choose Starter', ctaHref: path('app_checkout', {plan: 'starter'})},
        {name: 'Pro', price: '$59', period: '/month', badge: 'Recommended', featured: true, features: ['Unlimited seats', 'Priority support'], ctaLabel: 'Choose Pro', ctaHref: path('app_checkout', {plan: 'pro'})}
    ]"
/>
```

## API Reference

### `<twig:PricingTable>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | `'Simple, transparent pricing'` | Section heading rendered as an `h2`. |
| `description` | `string\|null` | `null` | Supporting line under the heading. |
| `plans` | `array` | `[]` | Pricing tiers: `[{name, description?, price, period?, badge?, featured?, features: string[], ctaLabel?, ctaHref?}]`. |

| Block | Description |
| --- | --- |
| `header` | Optional extra header control below the description, such as a billing-cycle `SegmentedControl`. |
| `footer` | Optional footnote or enterprise note rendered below the pricing grid. |
