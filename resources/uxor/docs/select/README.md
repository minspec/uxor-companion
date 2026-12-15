# Select

A styled native select for choosing from a list of options. Add `multiple` to allow more than one selection.

```twig {"preview":true}
<form class="w-full max-w-sm">
    <label for="countries" class="mb-2.5 block text-sm font-medium text-heading">Select an option</label>
    <twig:Select id="countries">
        <option selected>Choose a country</option>
        <option value="US">United States</option>
        <option value="CA">Canada</option>
        <option value="FR">France</option>
        <option value="DE">Germany</option>
    </twig:Select>
</form>
```

## Installation

```bash
php bin/console ux:install select --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

```twig
<twig:Select>
    <option value="1">1</option>
    <option value="2">2</option>
    <option value="3">3</option>
</twig:Select>
```

## Examples

### Multiple

Apply the `multiple` attribute to the select component to allow users to select one or more options. It shows as a
list box, without the chevron; give it no placeholder option, which would be a choice like any other.

For this example, install the [label](../label/README.md) recipe.

```twig {"preview":true}
<form class="w-full max-w-sm">
    <twig:Label for="countries" class="mb-2.5">Select an option</twig:Label>
    <twig:Select id="countries" multiple>
        <option value="US">United States</option>
        <option value="CA">Canada</option>
        <option value="FR">France</option>
        <option value="DE">Germany</option>
    </twig:Select>
</form>
```

### Disabled state

Apply the `disabled` attribute to the select component to prevent users from interacting with it.

For this example, install the [label](../label/README.md) recipe.

```twig {"preview":true}
<form class="w-full max-w-sm">
    <twig:Label for="countries" class="mb-2.5">Select an option</twig:Label>
    <twig:Select id="countries" disabled>
        <option selected>Choose a country</option>
        <option value="US">United States</option>
        <option value="CA">Canada</option>
        <option value="FR">France</option>
        <option value="DE">Germany</option>
    </twig:Select>
</form>
```

## API Reference

### `<twig:Select>`

| Block | Description |
| --- | --- |
| `content` | The select options (`<option>` elements). |
