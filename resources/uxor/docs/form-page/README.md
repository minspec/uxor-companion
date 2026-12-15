# Form Page

A create or edit screen wrapping a Symfony form in a card with breadcrumbs, page header, feedback alert, Save/Cancel footer, and an optional danger slot.

```twig {"preview":true}
<div class="w-full">
    <twig:FormPage
        :form="form"
        title="Edit project"
        description="Update workspace metadata and visibility settings."
        sectionTitle="General"
        sectionDescription="These settings appear across the workspace navigation."
        cancelHref="#"
        :breadcrumbs="[{label: 'Home', href: '#'}, {label: 'Projects', href: '#'}, {label: 'Edit'}]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install form-page --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `breadcrumb`, `page-header`, `alert`, `button`, `card`, `form-theme`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

`FormPage` renders its own `PageHeader` (`h1`), so leave a layout's `page_title` block empty when extending `layouts/app.html.twig`. It applies `form/uxor_layout.html.twig` directly to `form`, so it works even if `twig.form_themes` is not configured globally. By default it renders every field and root form errors once via `form_widget(form)`; override the `fields` block when you want a multi-column grid or grouped sections (`FormPage` emits `form_errors(form)` automatically above custom `fields`, so do not call `form_errors(form)` inside `fields`). Pass `feedback` as a controller variable rather than reading `app.flashes` (since `layouts/base.html.twig` already drains `app.flashes` into toasts).

```twig
{% extends 'layouts/app.html.twig' %}

{% block title %}Edit project{% endblock %}
{% block content %}
    <twig:FormPage
        :form="form"
        title="Edit project"
        :cancelHref="path('app_project_show', {id: project.id})"
        submitLabel="Save project"
    >
        <twig:block name="danger">
            <twig:DangerZone
                actionTitle="Delete project"
                actionLabel="Delete project"
                :action="path('app_project_delete', {id: project.id})"
                :token="csrf_token('delete-project-' ~ project.id)"
            />
        </twig:block>
    </twig:FormPage>
{% endblock %}
```

Return HTTP `422 Unprocessable Entity` from your controller when a submitted form is invalid so Symfony UX Turbo renders the validation errors inline.

`cancelHref` and breadcrumb `href` values keep relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`.

## API Reference

### `<twig:FormPage>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `form` | `Symfony\Component\Form\FormView` | _required_ | The Symfony form rendered through the `form-theme` recipe. |
| `title` | `string` | _required_ | The page heading rendered as an `h1` through `PageHeader`. |
| `description` | `string\|null` | `null` | Supporting line under the page heading. |
| `breadcrumbs` | `array` | `[]` | Optional breadcrumb trail items: `[{label, href?}]`. |
| `sectionTitle` | `string\|null` | `null` | Optional heading (`h2`) for the form card. |
| `sectionDescription` | `string\|null` | `null` | Optional explanation under `sectionTitle`. |
| `submitLabel` | `string` | `'Save changes'` | Label of the primary submit button. |
| `cancelHref` | `string\|null` | `null` | Optional destination for the Cancel link button; a URL other than relative, http(s), mailto or tel renders `#`. |
| `cancelLabel` | `string` | `'Cancel'` | Label of the Cancel button when `cancelHref` is set. |
| `feedback` | `string\|null` | `null` | Optional safe message shown in an `Alert` above the form. |
| `feedbackVariant` | `'brand'\|'danger'\|'warning'\|'success'` | `'danger'` | Visual style of the feedback alert. |

| Block | Description |
| --- | --- |
| `headerActions` | Optional extra actions in the page header. |
| `fields` | Optional custom field layout inside the `<form>`; defaults to `form_widget(form)`. `FormPage` renders `form_errors(form)` automatically above custom `fields`, so do not call `form_errors(form)` inside this block. |
| `actions` | Optional extra footer controls placed beside the Save and Cancel buttons. |
| `danger` | Optional section below the form card, such as a `DangerZone`. |
