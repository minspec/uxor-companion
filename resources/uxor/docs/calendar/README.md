# Calendar

Pick a date, several dates or a range, inline in the page: keyboard navigation, disabled dates and bounds, several months, locales and right-to-left, and hidden inputs a form or a Live Component reads.

```twig {"preview":true}
<twig:Calendar today="2026-03-15" selected="2026-03-12" captionLayout="dropdown" class="mx-auto rounded-base border border-default bg-neutral-primary" />
```

## Installation

```bash
php bin/console ux:install calendar --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/extra-bundle`, `twig/html-extra:^3.24.0`, `twig/intl-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

Formatting the month and day names needs PHP's `intl` extension for every locale but `en`.

## Usage

```twig
<twig:Calendar
    mode="single | multiple | range"
    name="date"
    selected="2026-03-15"
    minDate="2026-01-01"
    :disabled="['2026-03-20']"
/>
```

Dates are `Y-m-d` strings, in and out. A value that is not a real `Y-m-d` date (`2026-13-45`, a raw form
submission) is ignored, never parsed.

### In a form

With `name`, the calendar renders hidden inputs that the form submits:

| `mode` | inputs |
|---|---|
| `single` | `name` |
| `multiple` | `name[]`, one per date |
| `range` | `name[from]` and `name[to]` |

`inputAttr` adds attributes to them, e.g. `:inputAttr="{form: 'booking'}"` for a form elsewhere on the page (inline event handlers, `on…`, are left out: behavior belongs in a Stimulus controller). Each pick
dispatches `input` and `change` on the inputs, as a typed field would. The day and navigation buttons are
`type="button"`: they never submit the form. A reset of the form (a reset button, or Back to a GET form through
the layouts' [`uxor-form-reset`](../layouts/README.md#back-and-forms)) brings back the month and dates the server rendered,
with no `input` or `change`, in the same task (a `FormData` taken right after `form.reset()` holds them): a reset
another listener cancels (`preventDefault()` on the `reset` event) changes nothing, as for the native fields; one
cancelled by a window listener added after the calendar's is put back as soon as the event is over. That holds for inputs tied to a form outside the calendar (`inputAttr: {form: …}`), even
before a multiple calendar has any.

`minDate`, `maxDate` and `disabled` only guide the user: check the submitted dates on the server (Symfony's `Range`,
`GreaterThan` constraints).

### With a Live Component

Bind the selection to a property with `model` (not `data-model`, which a Twig component inside a Live Component reads
as its own binding):

```twig
{# a string property, e.g. #[LiveProp(writable: true)] public ?string $day = null; #}
<twig:Calendar model="day" :selected="day" />

{# range: an array property with `from` and `to`, e.g. public array $stay = ['from' => null, 'to' => null]; #}
<twig:Calendar mode="range" model="stay" :selected="[stay.from, stay.to]" />
```

When a re-render changes `minDate`, `maxDate`, `disabled`, `modifiers`, `today` or `locale`, the calendar updates
without losing its month or selection. `numberOfMonths`, `showWeekNumber`, `fixedWeeks`, `weekStartsOn` and
`captionLayout` take effect on the next full render. Several dates (`multiple`) cannot bind to one property: submit
them with a Live action that reads the form.

### Events and other controllers

- `uxor-calendar:select` (detail: `selected`, `mode`, `source`: `click`, `key`, `api`, or `reset` when the form holding
  its inputs is reset) after each change, and
  `uxor-calendar:month-change` (detail: `month`) on navigation. Both bubble.
- From another Stimulus controller: `calendar.canSelect('2026-03-20')` and `calendar.select(['2026-03-20'])`, which
  refuses disabled dates and, in range mode, a range over a disabled day.
- A button inside the calendar with `data-action="click->uxor-calendar#selectDate"` and `data-uxor-calendar-date-param` selects
  that date (presets below).

## Examples

### Range over two months

A range cannot span a disabled day: a click past one starts a new range.

```twig {"preview":true}
<twig:Calendar
    mode="range"
    today="2026-03-15"
    month="2026-03-01"
    :selected="['2026-03-09', '2026-03-13']"
    :disabled="['2026-03-21', '2026-03-22']"
    numberOfMonths="2"
    class="mx-auto rounded-base border border-default bg-neutral-primary"
/>
```

### Several dates

```twig {"preview":true}
<twig:Calendar
    mode="multiple"
    today="2026-03-15"
    month="2026-03-01"
    :selected="['2026-03-04', '2026-03-11', '2026-03-18']"
    class="mx-auto rounded-base border border-default bg-neutral-primary"
/>
```

### Presets and booked dates

`modifiers` flags days with `data-<name>="true"`, for your own styles.

For this example, install the [button](../button/README.md) recipe.

```twig {"preview":true}
{% set booked = ['2026-03-17', '2026-03-18', '2026-03-19'] %}
<twig:Calendar
    today="2026-03-15"
    selected="2026-03-16"
    :disabled="booked"
    :modifiers="{booked: booked}"
    minDate="2026-03-15"
    weekStartsOn="1"
    showWeekNumber
    class="mx-auto rounded-base border border-default bg-neutral-primary [&_[data-booked=true]_button]:text-fg-danger"
>
    <div class="mt-3 flex gap-2 border-t border-default pt-3">
        {% for preset in [{label: 'Today', date: '2026-03-15'}, {label: 'Tomorrow', date: '2026-03-16'}, {label: 'In a week', date: '2026-03-22'}] %}
            <twig:Button variant="outline" size="xs" class="flex-1" data-action="click->uxor-calendar#selectDate" data-uxor-calendar-date-param="{{ preset.date }}">{{ preset.label }}</twig:Button>
        {% endfor %}
    </div>
</twig:Calendar>
```

### Locale and right to left

```twig {"preview":true}
<div dir="rtl" class="flex justify-center">
    <twig:Calendar today="2026-03-15" selected="2026-03-12" locale="ar" class="rounded-base border border-default bg-neutral-primary" />
</div>
```

## Accessibility

- Each month is a `role="grid"` named by its caption; each day is a button named by its full date. The server writes
  a day's number as the browser does (Korean "19일", Czech "19."), so the name holds the text the button shows before
  the controller connects too.
- Arrow keys move by day and week (swapped in right-to-left), Home and End to the week's ends, Page Up and Page Down by
  month; one day takes the Tab focus.
- Disabled days are disabled buttons, struck through.

Built from the `calendar` recipe of the Symfony UX Toolkit shadcn kit (3.5.1, MIT), with this kit's colors and icons.

## API Reference

### `<twig:Calendar>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `mode` | `'single'\|'multiple'\|'range'` | `'single'` | The selection mode. |
| `name` | `string\|null` | `null` | The name of the hidden inputs holding the selection, so a form submits it: `name` (single), `name[]` (multiple), `name[from]` and `name[to]` (range). |
| `selected` | `string\|array<string>\|null` | `null` | The selected dates, as `Y-m-d` strings; in `range` mode, the start then the end. Anything else is ignored. |
| `month` | `string\|null` | `null` | The first month displayed, as a `Y-m-d` string. |
| `numberOfMonths` | `int` | `1` | The number of months displayed side by side. |
| `captionLayout` | `'label'\|'dropdown'` | `'label'` | Whether the caption is a label or month and year dropdowns. |
| `showOutsideDays` | `boolean` | `true` | Whether the days of the surrounding months are displayed. |
| `showWeekNumber` | `boolean` | `false` | Whether a leading column shows the ISO week number. |
| `fixedWeeks` | `boolean` | `false` | Whether every month displays six weeks. |
| `weekStartsOn` | `int` | `0` | The first day of the week, from `0` for Sunday to `6` for Saturday. |
| `locale` | `string\|null` | `null` | The locale of the month, weekday and day names; without it, the request's locale. |
| `today` | `string\|null` | `null` | The date shown as today, as a `Y-m-d` string; without it, the server's today. |
| `disabled` | `array<string>` | `[]` | The dates that cannot be selected, as `Y-m-d` strings. |
| `minDate` | `string\|null` | `null` | The earliest selectable date, as a `Y-m-d` string. |
| `maxDate` | `string\|null` | `null` | The latest selectable date, as a `Y-m-d` string. |
| `startMonth` | `string\|null` | `null` | The earliest month navigation reaches, as a `Y-m-d` string. |
| `endMonth` | `string\|null` | `null` | The latest month navigation reaches, as a `Y-m-d` string. |
| `modifiers` | `array<string,array<string>>` | `[]` | Extra flags: each name (lowercase letters, digits, dashes) with its `Y-m-d` dates, rendered as `data-<name>="true"` on those days. |
| `model` | `string\|null` | `null` | A Live Component property the selection is bound to (`date`; `stay`, an array with `from` and `to`, in range mode). Use it rather than `data-model`, which a Twig component inside a Live Component reads as its own binding. |
| `inputAttr` | `array<string,string\|bool>` | `[]` | Extra attributes for the hidden inputs, such as `{form: 'booking'}` or `{disabled: true}`; `type`, `name`, `value` and inline event handlers (`on…`) are left out. |
| `label` | `string` | `'Calendar'` | The calendar's accessible name. |
| `previousLabel` | `string` | `'Previous month'` | The accessible name of the previous month button. |
| `nextLabel` | `string` | `'Next month'` | The accessible name of the next month button. |

| Block | Description |
| --- | --- |
| `content` | Content below the month grids, such as preset buttons: a button with `data-action="click->uxor-calendar#selectDate"` and `data-uxor-calendar-date-param="<Y-m-d>"` selects that date. |
