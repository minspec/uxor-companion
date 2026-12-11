# Searchable records with a modal editor

This workflow connects normally installed UXor components to application business code. It demonstrates a searchable, sortable, paginated list; a modal editor; server validation; successful-save updates; feedback; focus; and browser history. Adapt the domain, persistence and access control to the consuming application.

Read this guide through `uxor://workflow/customer-management` or `vendor/bin/uxor workflow customer-management`. The corresponding UXor component contracts are in the packaged `uxor://reference/<recipe>/README.md` resources. Inspect installed application files and the project's dependency locks before applying it.

## Start with the intended behavior

List navigation owns search, sort and page history. Editing opens over that list without adding a history entry. An invalid form keeps the editor open and identifies the field error. A successful save refreshes the relevant list, closes the editor, adds feedback once and returns focus to a useful control. A direct edit URL also works as an ordinary server-rendered form.

| Responsibility | Existing capability or application code |
| --- | --- |
| List rendering, query normalization and pagination | Installed UXor `data-table` |
| List data, allowed sorting and persistence | Application table subclass and repository |
| Fields, validation and CSRF | Symfony Form and Validator with UXor `form-theme` |
| Dialog behavior and cleanup | Installed UXor `modal` |
| List/editor replacement and feedback delivery | Turbo Streams and UXor `toast` |
| Focus after the edited row moves or disappears | Small application Stimulus controller |
| Authentication and permission checks | The consuming application's security model |

Install the selected recipes through Symfony UX Toolkit (`bin/console ux:install data-table modal form-theme toast --kit=https://github.com/xormania/uxor:<version>`) and complete its printed dependency commands plus each README's CSS and configuration steps. Keep the application's chosen kit release explicit.

Installed PHP belongs in the application's normal `src/UXor/` tree under `App\UXor\`, using its `App\` PSR-4 mapping and service discovery. Runtime PHP, Twig and browser dependencies remain in `require`; Toolkit and `xormania/uxor-companion` stay in `require-dev`.

## Connect application data to the table

Create one application class extending `App\UXor\DataTable\AbstractDataTable`. Implement `columns()`, protected `countRows(TableQuery): int` and protected `loadRows(TableQuery): array`. Both data operations apply the same filters. Load only the requested page using `$query->offset()` and `$query->pageSize`.

Declare allowed sort fields in the columns and map normalized `$query->sortField` and `$query->direction` to the repository query. SQL identifiers must be application-controlled; never pass a query parameter as a SQL column expression. Sort Name and Email through normalized allowed fields with a stable record-ID tie-breaker before pagination.

The list controller passes `$table->handleRequest($request)` to its template. Render `<twig:DataTable :table="table" id="customers" />` and use `<twig:block name="cell_edit">` for the edit action. Give row actions stable IDs such as `edit-customer-42`.

Keep the list query in edit links and the form action. The successful refresh needs the original list's search, sort and page context. Build the refreshed table against the **list route's URL**, rather than the edit route, so generated table links keep pointing at the list.

## Put a regular form inside the editor frame

The list page contains an empty `<turbo-frame id="customer-editor">`. Edit links target that frame with `data-turbo-frame="customer-editor"`. The edit response includes the matching frame and an open UXor Modal with the Symfony form inside it.

Choose this framed representation when the request targets that editor frame. A direct request renders the same form as an ordinary page with a route back to the list. The edit frame does not promote browser history; table navigation retains its own history behavior.

Use Symfony server-side constraints for the fields and the UXor form theme for labels, help and accessible errors:

```php
$form->handleRequest($request);
if ($form->isSubmitted() && $form->isValid()) {
    // Persist through the application's repository and return the chosen response.
}
// A submitted invalid form renders with HTTP 422; an initial GET renders with 200.
```

Return the matching editor frame on HTTP 422 so Turbo replaces its contents while keeping the dialog interaction. Ensure the invalid field's error is visible and referenced by `aria-describedby`, with `aria-invalid` set. Direct focus to the first invalid field; on initial opening, focus a useful form control. Reuse Modal's behavior instead of managing another dialog lifecycle manually.

## Return one coherent successful-save response

After persistence, an accepted Turbo Stream response performs these operations:

```twig
<turbo-stream action="replace" target="customers">
    <template>{{ include('customer/_table.html.twig') }}</template>
</turbo-stream>
<turbo-stream action="replace" target="customer-editor">
    <template><turbo-frame id="customer-editor"></turbo-frame></template>
</turbo-stream>
<twig:Toast:Stream variant="success">Customer saved.</twig:Toast:Stream>
```

Set Symfony UX Turbo's stream request format when returning this representation so the response has the correct media type. The full table replacement retains its stable ID and the original list URL/query. Replacing the editor removes the dialog, letting its controller clean up. The toast stream delivers into the existing permanent toast region.

Add a small Stimulus controller to the replacement editor frame that restores focus to the edited row's action on `connect()`, falling back to the list's search control if the record moved off the current filtered page.

For an ordinary non-stream browser submission, add a flash message and respond with HTTP 303 to the list route, preserving its query. Render that flash through `Toast:Stream` on the list page so the form still works cleanly with JavaScript disabled.

## Verify the interaction and dependency boundary

Check the served application, including its real assets and Content Security Policy:

1. Search, change sort and change page. Back and Forward restore the intended list state without turning list controls into edit-route links.
2. Open the editor with the keyboard, inspect focus and submit invalid values. Assert HTTP 422, visible accessible errors and focus on the invalid field while the list URL stays unchanged.
3. Correct and submit the form. Observe the saved list content, removed dialog, one feedback message and useful restored focus. Reload to confirm persistence.
4. Walk list history after saving. Confirm the editor does not reappear and updated content does not revert to stale cached data. Exercise the row-leaves-filter/page case.
5. Open the edit URL directly with JavaScript disabled. Verify server validation and a successful HTTP 303 redirect. In an isolated `--no-dev` install, boot the application and render its installed components.

Wait for the actual frame/stream response and resulting DOM state rather than an unrelated `turbo:load` event. Capture console errors, page errors, failed requests and CSP violations during the journey. Use per-request CSP nonces on any long-lived PHP runtime (such as FrankenPHP worker mode).
