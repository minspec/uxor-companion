# CRUD resource screens (index, detail, form, and delete)

This workflow composes UXor's block-first CRUD recipes so index, show, create/edit, and destructive delete screens stay consistent without hand-assembling page chrome from scratch.

Read this guide through `uxor://workflow/crud-resource-screens` or `vendor/bin/uxor workflow crud-resource-screens`.

## Recipes to install

Run `uxor_plan` with `layouts,resource-index,resource-detail,form-page,danger-zone` plus either `data-table` (Turbo Frame server table) or `data-table-live` (Live Component with bulk selection and instant filtering):

| Screen | Recipe | Twig component |
| --- | --- | --- |
| Application shell (`layouts/app.html.twig`) | `layouts` | `{% extends 'layouts/app.html.twig' %}` |
| Collection index + empty state | `resource-index` | `<twig:ResourceIndex>` |
| Resource show + responsive aside | `resource-detail` | `<twig:ResourceDetail>` |
| Create / edit Symfony form screen | `form-page` | `<twig:FormPage>` |
| Destructive delete with confirmation dialog | `danger-zone` | `<twig:DangerZone>` |

## 1. Index screen (`<twig:ResourceIndex>`)

```twig
{% extends 'layouts/app.html.twig' %}

{% block title %}Projects{% endblock %}
{% block content %}
    <twig:ResourceIndex
        title="Projects"
        description="Manage active client workspaces."
        :count="totalCount ~ ' projects'"
        createLabel="New project"
        :createHref="path('app_project_new')"
        :empty="totalCount == 0"
        emptyTitle="No projects yet"
        emptyDescription="Create your first project to invite collaborators."
    >
        <twig:DataTable :table="table" id="projects" label="Projects" />
    </twig:ResourceIndex>
{% endblock %}
```

## 2. Detail screen (`<twig:ResourceDetail>`)

```twig
{% extends 'layouts/app.html.twig' %}

{% block title %}{{ project.name }}{% endblock %}
{% block content %}
    <twig:ResourceDetail
        :title="project.name"
        :description="'Updated ' ~ project.updatedAt|date('j F Y')"
        :status="project.statusLabel"
        statusVariant="success"
        :editHref="path('app_project_edit', {id: project.id})"
        :breadcrumbs="[{label: 'Home', href: path('app_home')}, {label: 'Projects', href: path('app_project_index')}, {label: project.name}]"
        :details="[
            {label: 'Owner', value: project.owner.name},
            {label: 'Visibility', value: project.visibilityLabel}
        ]"
    >
        {# Related items table or Tabs #}
        <twig:block name="aside">
            <twig:DangerZone
                :id="'delete-project-' ~ project.id"
                actionTitle="Delete project"
                actionLabel="Delete project"
                :action="path('app_project_delete', {id: project.id})"
                :token="csrf_token('delete-project-' ~ project.id)"
                method="DELETE"
            />
        </twig:block>
    </twig:ResourceDetail>
{% endblock %}
```

## 3. Create / edit screen (`<twig:FormPage>`)

`FormPage` applies `form/uxor_layout.html.twig` directly to `form` (rendering root errors once via `form_widget(form)` by default, or automatically emitting `form_errors(form)` above a custom `fields` block — do not call `form_errors(form)` again inside `fields`). Return HTTP `303 See Other` on success and HTTP `422 Unprocessable Entity` on invalid submissions so Turbo Drive renders validation errors inline:

```php
if ($form->isSubmitted() && $form->isValid()) {
    $em->flush();
    $this->addFlash('success', 'Project saved.');

    return $this->redirectToRoute('app_project_show', ['id' => $project->getId()], Response::HTTP_SEE_OTHER);
}

return $this->render('project/edit.html.twig', ['form' => $form, 'project' => $project], new Response(null, $form->isSubmitted() ? 422 : 200));
```

```twig
<twig:FormPage
    :form="form"
    title="Edit project"
    :cancelHref="path('app_project_show', {id: project.id})"
    submitLabel="Save project"
/>
```

## Verify

1. Exercise empty index, populated index, detail view, invalid edit (HTTP 422), valid edit (HTTP 303 + flash toast), and confirmed deletion via CSRF POST.
2. Verify `DangerZone` omits the mutation form and token whenever `action` (must be a same-origin relative path), `token`, or `:disabled="true"` blocks deletion, and that `framework.http_method_override: true` is enabled if you pass `method="DELETE"`.
