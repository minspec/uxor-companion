# Resource Index

A collection index screen with breadcrumb, page header, optional KPI strip, filter toolbar, list area, and built-in empty state.

For this example, install the [segmented-control](../segmented-control/README.md), [stat-card](../stat-card/README.md), and [table](../table/README.md) recipes.

```twig {"preview":true}
<div class="w-full">
    <twig:ResourceIndex
        title="Projects"
        description="Manage active client workspaces and deployment pipelines."
        count="24 projects"
        createLabel="New project"
        createHref="#"
        :breadcrumbs="[{label: 'Home', href: '#'}, {label: 'Projects'}]"
    >
        <twig:block name="stats">
            <div class="grid grid-cols-1 gap-4 @2xl:grid-cols-3">
                <twig:StatCard label="Active" value="18" trend="up" change="+3" period="this month" />
                <twig:StatCard label="In review" value="4" />
                <twig:StatCard label="Archived" value="2" />
            </div>
        </twig:block>
        <twig:block name="toolbar">
            <twig:SegmentedControl value="all" label="Filter projects">
                <twig:SegmentedControl:Item value="all">All</twig:SegmentedControl:Item>
                <twig:SegmentedControl:Item value="active">Active</twig:SegmentedControl:Item>
                <twig:SegmentedControl:Item value="archived">Archived</twig:SegmentedControl:Item>
            </twig:SegmentedControl>
        </twig:block>
        <twig:Card>
            <twig:Table>
                <twig:Table:Header>
                    <twig:Table:Row>
                        <twig:Table:Head>Project</twig:Table:Head>
                        <twig:Table:Head>Owner</twig:Table:Head>
                        <twig:Table:Head>Status</twig:Table:Head>
                    </twig:Table:Row>
                </twig:Table:Header>
                <twig:Table:Body>
                    <twig:Table:Row>
                        <twig:Table:Cell class="font-medium text-heading">Atlas API</twig:Table:Cell>
                        <twig:Table:Cell>Bonnie Green</twig:Table:Cell>
                        <twig:Table:Cell><twig:Badge variant="success">Active</twig:Badge></twig:Table:Cell>
                    </twig:Table:Row>
                    <twig:Table:Row>
                        <twig:Table:Cell class="font-medium text-heading">Northwind Portal</twig:Table:Cell>
                        <twig:Table:Cell>Jese Leos</twig:Table:Cell>
                        <twig:Table:Cell><twig:Badge variant="warning">In review</twig:Badge></twig:Table:Cell>
                    </twig:Table:Row>
                </twig:Table:Body>
            </twig:Table>
        </twig:Card>
    </twig:ResourceIndex>
</div>
```

## Installation

```bash
php bin/console ux:install resource-index --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `breadcrumb`, `page-header`, `badge`, `button`, `card`, `empty-state`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

`ResourceIndex` renders its own `PageHeader` (`h1`), so leave a layout's `page_title` block empty when extending `layouts/app.html.twig`. Pass any `Table`, `DataTable`, `DataTableLive`, or card list as the default `content` block, and flip `empty` to `true` when the query returns no items.

```twig
{% extends 'layouts/app.html.twig' %}

{% block title %}Projects{% endblock %}
{% block content %}
    <twig:ResourceIndex
        title="Projects"
        description="All workspaces in your organization."
        :count="projects|length ~ ' projects'"
        createLabel="New project"
        :createHref="path('app_project_new')"
        :empty="projects is empty"
        emptyTitle="No projects yet"
        emptyDescription="Create your first workspace to invite collaborators."
    >
        <twig:DataTable :table="table" id="projects" label="Projects" />
    </twig:ResourceIndex>
{% endblock %}
```

`createHref`, `emptyActionHref`, and breadcrumb `href` values keep relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`.

## Examples

### Empty collection

Pass `:empty="true"` to swap the collection slot for an `EmptyState` card automatically reusing `createLabel` and `createHref` (or overriding them with `emptyActionLabel`, `emptyActionHref`, or the `emptyActions` block).

```twig {"preview":true}
<div class="w-full">
    <twig:ResourceIndex
        title="Webhooks"
        description="Receive real-time HTTP notifications when workspace events occur."
        :empty="true"
        emptyTitle="No webhooks configured"
        emptyDescription="Add an endpoint URL to start delivering signed event payloads."
        createLabel="Add endpoint"
        createHref="#"
    />
</div>
```

## API Reference

### `<twig:ResourceIndex>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | _required_ | The page heading rendered as an `h1` through `PageHeader`. |
| `description` | `string\|null` | `null` | A short description under the heading. |
| `count` | `int\|string\|null` | `null` | Optional total count or summary badge shown beside the toolbar. |
| `breadcrumbs` | `array` | `[]` | Optional breadcrumb trail items: `[{label, href?}]`. |
| `createLabel` | `string\|null` | `null` | Label for the primary create button in the header; rendered when `createHref` is set. |
| `createHref` | `string\|null` | `null` | Destination URL for the primary create button; a URL other than relative, http(s), mailto or tel renders `#`. |
| `empty` | `boolean` | `false` | When true, renders the `EmptyState` card instead of the `content` slot. |
| `emptyTitle` | `string` | `'Nothing here yet'` | Headline shown when `empty` is true. |
| `emptyDescription` | `string\|null` | `null` | Supporting line shown when `empty` is true. |
| `emptyActionLabel` | `string\|null` | `null` | Label for the empty-state CTA button; defaults to `createLabel`. |
| `emptyActionHref` | `string\|null` | `null` | Destination URL for the empty-state CTA button; defaults to `createHref`. A URL other than relative, http(s), mailto or tel renders `#`. |

| Block | Description |
| --- | --- |
| `actions` | Extra actions in the page header alongside the optional create button. |
| `stats` | Optional summary metrics (for example a `StatCard` grid) rendered above the toolbar. |
| `toolbar` | Optional filter controls, search input, or `SegmentedControl` view switcher. |
| `footer` | Optional footer below the collection, such as `Pagination`. |
| `emptyIcon` | Optional icon overriding the default `EmptyState` icon when `empty` is true. |
| `emptyActions` | Optional custom actions inside the `EmptyState` when `empty` is true. |
| `content` | The main collection content (a `Table`, `DataTable`, or card list), shown when `empty` is false. |
