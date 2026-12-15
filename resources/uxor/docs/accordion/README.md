# Accordion

Vertically stacked disclosure sections that expand and collapse in place, with WAI-ARIA keyboard navigation and reduced-motion transitions.

```twig {"preview":true}
<twig:Accordion idPrefix="faq-preview" class="max-w-xl">
    <twig:Accordion:Item value="install" :open="true">
        <twig:Accordion:Trigger>How does UXor install components?</twig:Accordion:Trigger>
        <twig:Accordion:Content>
            Symfony UX Toolkit copies each recipe's Twig templates and Stimulus controllers straight into your project so you own and customize every file.
        </twig:Accordion:Content>
    </twig:Accordion:Item>
    <twig:Accordion:Item value="runtime">
        <twig:Accordion:Trigger>Does it require Node.js in production?</twig:Accordion:Trigger>
        <twig:Accordion:Content>
            No. CSS builds through TailwindBundle's standalone CLI and JavaScript ships as native ES modules via AssetMapper.
        </twig:Accordion:Content>
    </twig:Accordion:Item>
    <twig:Accordion:Item value="motion">
        <twig:Accordion:Trigger>How is reduced motion handled?</twig:Accordion:Trigger>
        <twig:Accordion:Content>
            Chevron rotation and panel opacity fade honor the theme's motion tokens and stop immediately under reduced motion.
        </twig:Accordion:Content>
    </twig:Accordion:Item>
</twig:Accordion>
```

## Installation

```bash
php bin/console ux:install accordion --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Accordion :multiple="true" idPrefix="settings-sections">
    <twig:Accordion:Item value="general" :open="true">
        <twig:Accordion:Trigger>General</twig:Accordion:Trigger>
        <twig:Accordion:Content>Workspace name and default locale.</twig:Accordion:Content>
    </twig:Accordion:Item>
    <twig:Accordion:Item value="security">
        <twig:Accordion:Trigger>Security</twig:Accordion:Trigger>
        <twig:Accordion:Content>Password policy and active sessions.</twig:Accordion:Content>
    </twig:Accordion:Item>
</twig:Accordion>
```

- **Single vs. multiple:** by default (`multiple=false`), expanding one item collapses the others (and `connect()` keeps at most one item open). Pass `:multiple="true"` to let items stay open independently.
- **Headings & events:** pass `headingLevel` (`h2`–`h6`, default `h3`) to match the page outline. Toggling an item dispatches `uxor-accordion:toggle` (`detail: { value, open }`).
- **Keyboard:** `ArrowUp`, `ArrowDown`, `Home`, and `End` (without modifier keys) move focus between enabled triggers; `Enter` or `Space` toggles the focused section.

## Examples

### Flush multiple

```twig {"preview":true}
<twig:Accordion variant="flush" :multiple="true" idPrefix="flush-preview" class="max-w-xl">
    <twig:Accordion:Item value="a" :open="true">
        <twig:Accordion:Trigger>Billing cycle</twig:Accordion:Trigger>
        <twig:Accordion:Content>Invoices generate on the first business day of each month.</twig:Accordion:Content>
    </twig:Accordion:Item>
    <twig:Accordion:Item value="b" :open="true">
        <twig:Accordion:Trigger>Cancellation</twig:Accordion:Trigger>
        <twig:Accordion:Content>Downgrade or cancel at any time; access continues through the end of the period.</twig:Accordion:Content>
    </twig:Accordion:Item>
</twig:Accordion>
```

## API Reference

### `<twig:Accordion>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `multiple` | `boolean` | `false` | Whether several items can stay open at the same time. |
| `variant` | `'default'\|'flush'` | `'default'` | The visual container style: bordered card or divider-only flush list. |
| `idPrefix` | `string` | _generated_ | Prefix for generated trigger and panel ids; pass a unique prefix when rendering several accordions with overlapping values. |
| `headingLevel` | `'h2'\|'h3'\|'h4'\|'h5'\|'h6'` | `'h3'` | Heading tag wrapping each accordion trigger so sections match the surrounding document outline. |

| Block | Description |
| --- | --- |
| `content` | The accordion items, typically `Accordion:Item` components. |

### `<twig:Accordion:Content>`

| Block | Description |
| --- | --- |
| `content` | The collapsible panel body. |

### `<twig:Accordion:Item>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `value` | `string` | _required_ | Unique identifier for this item within the accordion. |
| `open` | `boolean` | `false` | Whether the item renders expanded. |

| Block | Description |
| --- | --- |
| `content` | The item's `Accordion:Trigger` and `Accordion:Content`. |

### `<twig:Accordion:Trigger>`

| Block | Description |
| --- | --- |
| `content` | The section heading label. |
