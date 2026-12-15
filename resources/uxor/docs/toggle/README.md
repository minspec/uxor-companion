# Toggle

A binary switch control built on a native checkbox input, with an optional label and a sliding knob that respects reduced motion.

```twig {"preview":true}
<twig:Toggle id="checked" value="" checked>
    Toggle me
</twig:Toggle>
```

## Installation

```bash
php bin/console ux:install toggle --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Toggle>
    Label
</twig:Toggle>
```

The knob slides (`translate`); under `prefers-reduced-motion` it moves at once. When `content` is empty (for example when an external `<label for="…">` labels the switch), the trailing label span and its `ms-3` margin are omitted.

## Examples

### Disabled

Apply the disabled attribute to disallow the users from making any further selections.

```twig {"preview":true}
<div class="flex flex-col gap-3">
    <twig:Toggle value="" disabled>
        Toggle me
    </twig:Toggle>

    <twig:Toggle value="" checked disabled>
        Toggle me
    </twig:Toggle>
</div>
```

## API Reference

### `<twig:Toggle>`

| Block | Description |
| --- | --- |
| `content` | The toggle label text. |
