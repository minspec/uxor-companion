# Form Field

A labelled form control with its help text and error message, wired by id (used by the form theme).

For this example, install the [input](../input/README.md) recipe.

```twig {"preview":true}
<div class="w-full max-w-sm space-y-6">
    <twig:FormField for="email" label="Email" help="We never share it." required>
        <twig:Input id="email" type="email" placeholder="name@example.com" aria-describedby="email_help" required />
    </twig:FormField>
    <twig:FormField for="username" label="Username" error="This username is already taken.">
        <twig:Input id="username" value="bonnie" aria-invalid="true" aria-describedby="username_error" />
    </twig:FormField>
</div>
```

## Installation

```bash
php bin/console ux:install form-field --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

For this example, install the [input](../input/README.md) recipe.

```twig
<twig:FormField for="email" label="Email" help="Hint" error="{{ error }}" required>
    <twig:Input id="email" aria-describedby="email_help email_error" aria-invalid="{{ error ? 'true' : 'false' }}" />
</twig:FormField>
```

The component lays out the label, help and error, and gives the help and the error their ids: `<for>_help` and `<for>_error`, as Symfony forms do. It does not change the control. Set these on the control yourself: `id` equal to `for`, `aria-describedby` with the two ids, and `aria-invalid="true"` when there is an error. `error` also takes a list of messages.

Group several controls (radios, checkboxes) with `as="fieldset"`: the label becomes the `legend`.

```twig
<twig:FormField as="fieldset" for="plan" label="Plan" aria-describedby="plan_help" help="You can change it later.">
    …radios…
</twig:FormField>
```

The `form-theme` recipe renders every Symfony form row through this component.

## API Reference

### `<twig:FormField>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `for` | `string` | _required_ | The id of the control (or of the group), which the label points to and the help/error ids derive from (`<for>_help`, `<for>_error`, as in Symfony forms). |
| `label` | `string\|null` | `null` | The visible label. |
| `help` | `string\|null` | `null` | A hint below the control. |
| `error` | `string\|string[]\|null` | `null` | An error message, or several, below the control. |
| `required` | `boolean` | `false` | Whether the field is required (adds a marker to the label). |
| `as` | `'div'\|'fieldset'` | `'div'` | A `fieldset` (with the label as its `legend`) groups several controls, such as radios; any other value renders a `div`. |
| `labelAttr` | `array<string,string\|bool>` | `[]` | Extra attributes for the label (or legend), e.g. `{class: 'sr-only'}`; inline event handlers (`on…`) are left out. |
| `helpAttr` | `array<string,string\|bool>` | `[]` | Extra attributes for the help text; inline event handlers (`on…`) are left out. |

| Block | Description |
| --- | --- |
| `content` | The control: an `Input`, `Select`, `Textarea`… with `id` set to `for`, and `aria-describedby`/`aria-invalid` as needed. |
