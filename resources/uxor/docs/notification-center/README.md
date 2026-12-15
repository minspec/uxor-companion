# Notification Center

An application shell notifications bell with an unread indicator, anchored popover feed, CSRF-protected mark-all-read action, and automatic empty state.

```twig {"preview":true}
<div class="flex min-h-88 w-full items-start justify-end pt-2">
    <twig:NotificationCenter
        id="preview-notifications"
        :open="true"
        markAllReadAction="#"
        markAllReadToken="preview-only"
        viewAllHref="#"
        :items="[
            {title: 'Deployment succeeded', description: 'Atlas API v2.4 is live in eu-west-1.', time: '2 minutes ago', href: '#', unread: true},
            {title: 'New comment on #1042', description: 'Bonnie Green mentioned you in Order #1042.', time: '18 minutes ago', href: '#', unread: true},
            {title: 'Weekly digest ready', description: 'Your team summary for March is available.', time: 'Yesterday'}
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install notification-center --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `badge`, `button`, `empty-state`, `indicator`, `popover`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Place `NotificationCenter` in your `Navbar` actions slot alongside `UserMenu`. When `unreadCount` is omitted or non-numeric, unread items are counted from `items` entries with `unread: true`, and each unread row pairs its visual dot with screen-reader `(Unread)` text.

```twig
<twig:NotificationCenter
    id="app-notifications"
    :items="notifications"
    :markAllReadAction="path('app_notifications_read_all')"
    :markAllReadToken="csrf_token('notifications-read-all')"
    :viewAllHref="path('app_notifications_index')"
/>
```

`viewAllHref` and `items[].href` keep relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`. `markAllReadAction` accepts relative same-origin paths only (such as `path(...)`); rejecting or omitting `markAllReadAction` or `markAllReadToken` omits both the form and hidden token.

## Examples

### Empty feed

When `items` is empty, the popover displays `EmptyState` inside the feed container.

```twig {"preview":true}
<div class="flex min-h-72 w-full items-start justify-end pt-2">
    <twig:NotificationCenter
        id="preview-notifications-empty"
        :open="true"
        :items="[]"
    />
</div>
```

## API Reference

### `<twig:NotificationCenter>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | `string` | _generated_ | Unique id for the popover; pass a stable id inside Live Components or Turbo Frames. |
| `title` | `string` | `'Notifications'` | Heading shown at the top of the popover and used as the dialog's accessible name. |
| `triggerLabel` | `string` | `'Notifications'` | Accessible label of the bell trigger button; unread count is appended when greater than zero. |
| `items` | `array` | `[]` | Notification rows: `[{title, description?, time?, href?, unread?}]`. |
| `unreadCount` | `int\|null` | `null` | Explicit unread count; when null, counted from items where `unread` is true. |
| `open` | `boolean` | `false` | Whether the popover renders open initially. |
| `placement` | `'bottom'\|'top'\|'left'\|'right'\|'bottom-start'\|'bottom-end'\|'top-start'\|'top-end'\|'left-start'\|'left-end'\|'right-start'\|'right-end'` | `'bottom-end'` | Placement of the popover relative to the trigger. |
| `markAllReadAction` | `string\|null` | `null` | Same-origin POST route to mark all notifications read (relative path only, e.g. `path(...)`); requires `markAllReadToken`. |
| `markAllReadToken` | `string\|null` | `null` | CSRF token for the mark-all-read POST form. |
| `markAllReadTokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in the mark-all-read POST form. |
| `markAllReadLabel` | `string` | `'Mark all read'` | Label of the mark-all-read submit button. |
| `viewAllHref` | `string\|null` | `null` | Optional link to the full notifications page; a URL other than relative, http(s), mailto or tel renders `#`. |
| `viewAllLabel` | `string` | `'View all notifications'` | Label of the `viewAllHref` footer link. |
| `emptyTitle` | `string` | `'All caught up'` | Headline shown inside the empty state when `items` is empty. |
| `emptyDescription` | `string` | `'No new notifications right now.'` | Supporting line shown inside the empty state when `items` is empty. |

| Block | Description |
| --- | --- |
| `footer` | Optional extra footer content placed below the notification list. |
