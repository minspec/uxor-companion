# FAQ Section

An expandable frequently asked questions section built on `Accordion`, with an optional contact support prompt.

```twig {"preview":true}
<div class="w-full max-w-3xl">
    <twig:FaqSection
        description="Answers to common questions about billing, security, and team workspaces."
        contactHref="#"
        :items="[
            {question: 'Can I change my plan later?', answer: 'Yes. Upgrades apply immediately with prorated billing, and downgrades take effect at the start of the next billing cycle.', open: true},
            {question: 'How does seat billing work?', answer: 'You are only billed for active workspace members. Pending invitations and deactivated accounts do not consume seats.'},
            {question: 'Where is our workspace data stored?', answer: 'All customer records are encrypted in transit and at rest in your selected EU or US region.'}
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install faq-section --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `accordion`, `button`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Pass `items` as `{question, answer, open?}` entries. Set `:multiple="true"` to allow several answers to remain expanded at once, or `variant="flush"` for a borderless divider style. `contactHref` keeps relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`.

```twig
<twig:FaqSection
    title="Billing FAQ"
    :contactHref="path('app_support')"
    :items="faqItems"
/>
```

## API Reference

### `<twig:FaqSection>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `idPrefix` | `string` | _generated_ | Unique prefix passed to the inner `Accordion` for trigger and panel ids. |
| `title` | `string` | `'Frequently asked questions'` | Section heading rendered as an `h2`. |
| `description` | `string\|null` | `null` | Supporting line under the heading. |
| `items` | `array` | `[]` | Question and answer items: `[{question, answer, open?}]`. |
| `multiple` | `boolean` | `false` | Whether multiple FAQ items may remain open simultaneously. |
| `variant` | `'default'\|'flush'` | `'default'` | Visual style forwarded to `Accordion`. |
| `contactTitle` | `string\|null` | `'Still have questions?'` | Optional heading for the contact prompt shown below the accordion when `contactHref` is set. |
| `contactDescription` | `string\|null` | `'Reach out to our team and we will get back to you quickly.'` | Optional description for the contact prompt. |
| `contactHref` | `string\|null` | `null` | Destination URL for the contact CTA button; a URL other than relative, http(s), mailto or tel renders `#`. |
| `contactLabel` | `string` | `'Contact support'` | Label of the contact CTA button. |
