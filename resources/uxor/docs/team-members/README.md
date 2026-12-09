# Team Members

A workspace membership settings card with an invite form, active member directory, last-owner protection, `ConfirmDialog` removal, and pending invitations.

```twig {"preview":true}
<div class="w-full max-w-2xl">
    <twig:TeamMembers
        inviteAction="#"
        inviteToken="preview-only"
        :members="[
            {name: 'Bonnie Green', email: 'bonnie@example.com', role: 'Owner', roleVariant: 'brand', cannotRemove: true, cannotRemoveReason: 'Assign another owner before leaving this workspace.'},
            {name: 'Jese Leos', email: 'jese@example.com', role: 'Admin', roleVariant: 'gray', removeAction: '#', removeToken: 'preview-only'},
            {name: 'Lana Byrd', email: 'lana@example.com', role: 'Member', roleVariant: 'gray', removeAction: '#', removeToken: 'preview-only'}
        ]"
        :invitations="[
            {email: 'neil@example.com', role: 'Member', sentAt: '2 days ago', cancelAction: '#', cancelToken: 'preview-only'}
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install team-members --kit=https://github.com/xormania/uxor:0.3.9
```

- **Recipes installed automatically:** `attributes`, `alert`, `avatar`, `badge`, `button`, `card`, `confirm-dialog`, `input`, `label`, `select`
- **Composer packages:** `twig/html-extra:^3.24.0`, `symfony/ux-icons:^2.20`, `symfony/ux-twig-component:^3.5`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Drops into `layouts/settings.html.twig`. Every mutation (invite, member removal, invitation cancellation) uses a native CSRF-protected POST form whose action must be a relative same-origin path (such as `path(...)`). Rejected or missing actions or tokens, `cannotRemove`, or `:readOnly="true"` disable the action without rendering a form or hidden token.

```twig
<twig:TeamMembers
    :inviteAction="path('app_team_invite')"
    :inviteToken="csrf_token('team-invite')"
    :members="members"
    :invitations="pendingInvitations"
/>
```

`cannotRemove` explains your policy in the UI (associated via `aria-describedby`); always enforce last-owner and permission rules on the server too.

## API Reference

### `<twig:TeamMembers>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `idPrefix` | `string` | _required_ | Unique id prefix for inputs, confirmation dialogs, and disabled-reason descriptions. |
| `title` | `string` | `'Team members'` | The card title rendered as an `h2`. |
| `description` | `string` | `'Invite collaborators and manage workspace roles.'` | Supporting explanation under the title. |
| `members` | `array` | `[]` | Active members: `[{name, email, role, roleVariant?, avatarSrc?, removeAction?, removeToken?, cannotRemove?, cannotRemoveReason?}]`. |
| `invitations` | `array` | `[]` | Pending invitations: `[{email, role, sentAt?, cancelAction?, cancelToken?}]`. |
| `roles` | `array` | `[{value: 'member', label: 'Member'}, {value: 'admin', label: 'Admin'}, {value: 'viewer', label: 'Viewer'}]` | Role options offered in the invite form: `[{value, label}]`. |
| `inviteAction` | `string\|null` | `null` | Same-origin POST route for inviting a member (relative path only, e.g. `path(...)`); requires `inviteToken`. |
| `inviteToken` | `string\|null` | `null` | CSRF token submitted with the invite POST form. |
| `tokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in invite, remove, and cancel POST forms. |
| `inviteLabel` | `string` | `'Send invite'` | Label of the invite submit button. |
| `readOnly` | `boolean` | `false` | Disables all mutations across the card without rendering mutation forms. |
| `readOnlyReason` | `string` | `'Team membership cannot be changed here.'` | Explanation referenced via `aria-describedby` when mutations are unavailable. |
| `feedback` | `string\|null` | `null` | Optional safe feedback message shown in an `Alert` at the top of the card. |
| `feedbackVariant` | `'brand'\|'success'\|'danger'\|'warning'` | `'success'` | Visual style of the feedback alert. |
