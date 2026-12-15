# Chart

Charts drawn with Symfony UX Chart.js in the theme's colors, light and dark, each with its data as a table.

```twig {"preview":true}
<div class="w-full max-w-xl p-4">
    <twig:Chart
        id="chart-revenue"
        title="Revenue by month"
        labelsHeader="Month"
        :labels="['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']"
        :datasets="[{label: '2025', data: [12, 19, 14, 17, 22, 24]}, {label: '2026', data: [15, 21, 18, 25, 28, 31]}]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install chart --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `theme`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-chartjs:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`
- **Importmap packages:** `chart.js`

Run the `composer require` command `ux:install` prints: Symfony Flex registers UX Chart.js and its Stimulus controller,
and adds `chart.js` to the import map. If `importmap.php` has no `chart.js` entry afterwards, run
`php bin/console importmap:require chart.js`. There is no stylesheet: the colors are the theme's `chart-1` to
`chart-6` and `chart-other` roles.

## Usage

Give the data, never colors: the series take the theme's chart roles in order, and the axes, legend and tooltip its
text and border roles. They follow light and dark as the theme switches. Charts on the same page share one pixel
to convert CSS colors for Chart.js, and each chart caches the colors resolved from its own theme.

```twig
<twig:Chart
    type="line"
    title="Visits this week"
    labelsHeader="Day"
    :labels="days"
    :datasets="[{label: 'Visits', data: visits}]"
/>
```

- `title` is required: it names the chart, its canvas and its data table. `description` adds one sentence saying what
  the chart shows; screen readers read it with the chart.
- `type`: `bar` (the default), `line`, `pie`, `doughnut`, `radar`, `polarArea`, `scatter` or `bubble`.
- `options` are Chart.js options, e.g. `{indexAxis: 'y'}` for horizontal bars or `{scales: {y: {beginAtZero: true}}}`.
- `size`: `sm`, `md` (the default), `lg` or `xl` sets the chart's height; it takes its container's width.
- `table`: `details` (the default) puts the data table behind a "Show the data as a table" toggle, `visible` always
  shows it, `hidden` keeps it for screen readers only.
- Up to six series get their own color; any series after the sixth is gray. Fold small series into an "Other" one, or
  split the chart.
- Category data may come as points instead of `labels` (`{x: 'Jan', y: 12}`, or `{y: 'Jan', x: 12}` with
  `indexAxis: 'y'`): the table takes its rows from the points, in order.
- Pass a stable `id` inside Live Components and Turbo Frames.

### With `ChartBuilderInterface`

Charts built in PHP with UX Chart.js keep working: pass the `Chart` object.

```php
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

$chart = $chartBuilder->createChart(Chart::TYPE_LINE)
    ->setData(['labels' => $days, 'datasets' => [['label' => 'Visits', 'data' => $visits]]])
    ->setOptions(['scales' => ['y' => ['beginAtZero' => true]]]);
```

```twig
<twig:Chart :chart="chart" title="Visits this week" />
```

`render_chart(chart, {'data-controller': 'uxor-chart'})` themes a chart drawn with UX Chart.js's own function, without the
title, description and table.

### A color of your own

A color the data gives is kept. To use a theme role, write it as a variable: it follows light and dark too.

```twig {"preview":true}
<div class="w-full max-w-xl p-4">
    <twig:Chart
        id="chart-signups"
        type="line"
        title="Sign-ups"
        description="Sign-ups grew every week."
        labelsHeader="Week"
        :labels="['W1', 'W2', 'W3', 'W4', 'W5']"
        :datasets="[{label: 'Sign-ups', data: [40, 52, 61, 70, 84], borderColor: 'var(--color-fg-success)', backgroundColor: 'var(--color-fg-success)'}]"
        :options="{scales: {y: {beginAtZero: true}}}"
    />
</div>
```

### Formatting the table's values

The table prints values as given. Format them in the `value` block, which gets `value`, its `dataset` and its `label`;
Chart.js formats the axes and tooltips through `options`.

```twig
<twig:Chart title="Revenue" :labels="months" :datasets="[{label: 'Revenue', data: revenue}]">
    <twig:block name="value">{{ value|number_format(0, '.', ',') }} €</twig:block>
</twig:Chart>
```

### Plugins

Register Chart.js plugins as UX Chart.js documents, on its `chartjs:init` event, in your own controller or
`assets/app.js`.

## Examples

### Doughnut

```twig {"preview":true}
<div class="w-full max-w-md p-4">
    <twig:Chart
        id="chart-traffic"
        type="doughnut"
        title="Traffic sources"
        labelsHeader="Source"
        :labels="['Search', 'Direct', 'Social', 'Email']"
        :datasets="[{label: 'Visits', data: [540, 310, 180, 90]}]"
    />
</div>
```

### Horizontal bars

```twig {"preview":true}
<div class="w-full max-w-xl p-4">
    <twig:Chart
        id="chart-tickets"
        title="Open tickets by team"
        labelsHeader="Team"
        size="sm"
        :labels="['Billing', 'Platform', 'Mobile', 'Web']"
        :datasets="[{label: 'Open', data: [7, 12, 4, 9]}, {label: 'Urgent', data: [1, 3, 0, 2]}]"
        :options="{indexAxis: 'y'}"
    />
</div>
```

### In a card, with its table shown

For this example, install the [card](../card/README.md) recipe.

```twig {"preview":true}
<div class="w-full max-w-xl p-4">
    <twig:Card class="max-w-none">
        <twig:Chart
            id="chart-orders"
            type="line"
            title="Orders"
            labelsHeader="Day"
            table="visible"
            size="sm"
            :labels="['Mon', 'Tue', 'Wed', 'Thu', 'Fri']"
            :datasets="[{label: 'Orders', data: [18, 24, 21, 30, 27]}]"
        />
    </twig:Card>
</div>
```

## Turbo and Live Components

- Turbo visits, Back, Turbo Frames, Turbo Streams and `data-turbo-permanent` elements create and destroy the chart
  with its canvas, so no chart outlives its page.
- In a Live Component, a re-render with new data updates the chart in place, and the table re-renders. Pass a stable
  `id`.

## Accessibility

- The chart is a `<figure>` named by its title; the canvas is an image (`role="img"`) named by the title and described
  by `description`.
- The data table gives every value in text, for keyboard and screen reader users who cannot read the canvas; the
  legend and the table name each series, so no information depends on color alone.
- Every series color reaches 3:1 against the page and cards in both themes.
- Chart animations use the theme’s `--uxor-motion-duration-normal` (150ms by default). Override it on the chart or
  an ancestor in milliseconds or seconds. Chart.js keeps an explicit `options.animation.duration` or `animation: false`.
- Under `prefers-reduced-motion`, the chart disables animation by default. An explicit `options.animation` takes precedence.

## Security

`type`, `size` and `table` fall back to their defaults for any other value. Labels and values are printed escaped in
the table, and the chart's data reaches the canvas as JSON in an attribute: Chart.js callbacks cannot come from the
server.

## API Reference

### `<twig:Chart>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | _required_ | The chart's title: it names the chart, its canvas and its data table. |
| `type` | `'bar'\|'line'\|'pie'\|'doughnut'\|'radar'\|'polarArea'\|'scatter'\|'bubble'` | `'bar'` | The Chart.js chart type; any other value draws a bar chart. |
| `labels` | `array` | `[]` | The category labels (the x axis, or the slices). |
| `datasets` | `array` | `[]` | The Chart.js datasets, each with a `label` and its `data`, plus any Chart.js dataset option. Leave colors out: the theme gives them. |
| `options` | `array` | `[]` | Chart.js options, merged over `{responsive: true, maintainAspectRatio: false}`. |
| `chart` | `Symfony\UX\Chartjs\Model\Chart\|null` | `null` | A chart built with `ChartBuilderInterface`; it replaces `type`, `labels`, `datasets` and `options`, and its attributes go on the canvas. |
| `description` | `string\|null` | `null` | One sentence saying what the chart shows ("Sales doubled in March"), printed under the title and given to screen readers. |
| `size` | `'sm'\|'md'\|'lg'\|'xl'` | `'md'` | The height of the chart. |
| `table` | `'details'\|'visible'\|'hidden'` | `'details'` | How the data table shows: behind a "Show the data" toggle, always, or for screen readers only. |
| `tableLabel` | `string` | `'Show the data as a table'` | The text of the toggle showing the data table. |
| `labelsHeader` | `string` | `'Label'` | The header of the table's label column, e.g. "Month". |
| `id` | `string\|null` | `null` | The base of the chart's ids; pass a stable one inside Live Components and Turbo Frames. |
| `hideTitle` | `boolean` | `false` | Whether the title is for screen readers only. |

| Block | Description |
| --- | --- |
| `value` | A value in the data table, as given; override it to format values (`value`, its `dataset` and its `label` are set). |
