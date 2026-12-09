# Rich Symfony forms with UXor controls

This workflow shows how to pair Symfony Forms (`form-theme`) with UXor's enhanced form controls (`password-input`, `date-picker`, `autocomplete`, `dropzone`, `editor`, `markdown-editor`) while keeping validation, Turbo Drive, and Back/Forward history clean.

Read this guide through `uxor://workflow/rich-forms` or `vendor/bin/uxor workflow rich-forms`.

## Recipes to install

Run `uxor_plan` with `form-theme` plus the rich inputs your form uses:

| Control | Recipe | Opt-in via Symfony FormType |
| --- | --- | --- |
| Base inputs, selects, checkboxes, radios, labels, errors | `form-theme` | `{% form_theme form 'form/uxor_layout.html.twig' %}` (or `twig.form_themes`) |
| Password with show/hide toggle & strength meter | `password-input` | `<twig:PasswordInput>` (re-masks on submit, reset, `turbo:before-cache`, and native bfcache `pagehide`/`pageshow`) |
| Calendar date / range picker | `date-picker` | `DateType` with `'widget' => 'single_text', 'block_prefix' => 'uxor_date_picker'` |
| Searchable select (Tom Select) | `autocomplete` | `ChoiceType` / `EntityType` with `'autocomplete' => true` |
| Drag-and-drop file upload with preview | `dropzone` | `DropzoneType` (disable upstream `@symfony/ux-dropzone/dist/style.min.css` in `controllers.json`) |
| Sanitized rich text (Tiptap) | `editor` | `App\UXor\Editor\Form\EditorType` + `uxor_editor_html` filter |
| Server-previewed Markdown | `markdown-editor` | `App\UXor\MarkdownEditor\Form\MarkdownType` + `uxor_markdown_html` filter |

## Required stylesheet imports

In `assets/styles/app.css`, import `uxor.css` first, followed by any installed control stylesheets (`uxor-autocomplete.css`, `uxor-dropzone.css`, `uxor-editor.css`):

```css
@import "tailwindcss";
@import "./uxor.css";
@import "./uxor-autocomplete.css";
@import "./uxor-dropzone.css";
@import "./uxor-editor.css";
```

## Controller and Turbo rules

1. Return HTTP `303 See Other` after a successful POST submission (`Response::HTTP_SEE_OTHER`), and HTTP `422 Unprocessable Entity` when the submitted form is invalid.
2. Keep `data-controller="uxor-form-reset"` on `<body>` (provided by `layouts`) so Back/Forward restores GET filter forms to the URL and preserves POST form drafts.
3. Pass a stable `id` or `idPrefix` on components and blocks with random default IDs (`DatePicker`, `Dropzone`, `Editor`, `MarkdownEditor`, `PasswordInput`, `Tooltip`, `Popover`, `Chart`, `Accordion`, `CommandPalette`, `ConfirmDialog`, and interactive settings/auth blocks) inside Live Components or Turbo Frames.
4. Run `uxor_doctor` (`--all-installed`) to verify every controller, importmap entry, stylesheet import, and `controllers.json` setting statically, then test invalid (422) and valid (303) submissions in a browser.
