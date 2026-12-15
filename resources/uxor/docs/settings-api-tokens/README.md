# Settings API Tokens

An API token management settings card with token generation, a one-time secret reveal box with `CopyButton`, active token table, and `ConfirmDialog` CSRF revocation.

```twig {"preview":true}
<div class="w-full max-w-3xl">
    <twig:ApiTokens
        createdToken="ux_live_example_9f8a7b6c5d4e3f2a1b0c"
        createAction="#"
        createToken="preview-only"
        :tokens="[
            {name: 'CI deploy runner', prefix: 'ux_live_4k9m…', scopes: ['deploy', 'read'], lastUsed: '14 minutes ago', expiresAt: 'Jun 12, 2026', revokeAction: '#', revokeToken: 'preview-only'},
            {name: 'Local staging sync', prefix: 'ux_live_8p2q…', scopes: ['read'], lastUsed: '3 days ago', expiresAt: 'Never', revokeAction: '#', revokeToken: 'preview-only'}
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install settings-api-tokens --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `alert`, `badge`, `button`, `card`, `confirm-dialog`, `copy-button`, `empty-state`, `input`, `label`, `select`, `table`, `turbo`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-icons:^3.9`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Drops into `layouts/settings.html.twig`. Store only a secure hash and short display prefix of each token in your database. Immediately after generating a token, place the plaintext secret in a dedicated single-use session attribute (not Symfony's generic flash bag), pop it in the controller before rendering, and pass it as a dedicated `createdToken` variable. `layouts/base.html.twig` renders its `toasts` block before `body` and drains `app.flashes`, so putting a token into generic flashes would display it in a toast and leave `createdToken` empty; for the same reason, pass `feedback` as a controller variable rather than reading `app.flashes`.

`ApiTokens` wires `data-controller="uxor-ephemeral"` (from the `turbo` recipe) onto the one-time reveal box as a labelled non-live region (`role="region"`), placing `role="status"` only on the generic `createdTokenTitle` heading so assistive technology never automatically announces the plaintext secret, and points `CopyButton` at the `<code>` element via `:target` so the secret is never duplicated into a data attribute. On normal Turbo Drive visits, `uxor-ephemeral` removes the box before caching; on promoted Turbo Frame visits (`data-turbo-action="advance"`), it leaves the live box on screen while removing it when Back restores the cached snapshot; and on native full-document navigations, it removes the box on `pagehide` and persisted `pageshow` so browsers that bfcache `Cache-Control: no-store` responses cannot restore the token on Back. When rendering a newly created token, also send HTTP `Cache-Control: no-store` and `<meta name="turbo-cache-control" content="no-cache">` in the page `<head>`.

The create form submits `name` and (when `expirations` is non-empty) `expires_in`, and both create and revoke POST forms send their CSRF token in the `tokenName` hidden field (default `'_token'`). `createAction` and `tokens[].revokeAction` accept relative same-origin paths only (such as `path(...)`); rejecting or omitting an action or token omits both the form and its hidden CSRF token (rendering a disabled Revoke button for that row). Setting `:readOnly="true"` omits the create form, displays `readOnlyReason`, and links disabled Revoke buttons to it via `aria-describedby`.

```php
// src/Controller/ApiTokensController.php
#[Route('/settings/api-tokens', name: 'app_api_tokens', methods: ['GET'])]
public function index(Request $request): Response
{
    $createdToken = $request->hasSession() ? $request->getSession()->remove('api_token_created') : null;

    $response = $this->render('settings/api_tokens.html.twig', [
        'createdToken' => is_string($createdToken) ? $createdToken : null,
        'tokens' => $this->tokenRepository->listForUser($this->getUser()),
    ]);

    if (is_string($createdToken)) {
        $response->headers->set('Cache-Control', 'no-store');
    }

    return $response;
}
```

```twig
{# templates/settings/api_tokens.html.twig #}
{% extends 'layouts/settings.html.twig' %}

{% block head %}
    {{ parent() }}
    {% if createdToken %}
        <meta name="turbo-cache-control" content="no-cache">
    {% endif %}
{% endblock %}
{% block title %}API tokens{% endblock %}
{% block page_title %}Settings{% endblock %}
{% block settings_content %}
    <twig:ApiTokens
        :createdToken="createdToken"
        :createAction="path('app_api_tokens_create')"
        :createToken="csrf_token('api-tokens-create')"
        :tokens="tokens"
    />
{% endblock %}
```

## Examples

### Empty token list

When `tokens` is empty, `ApiTokens` displays `EmptyState` below the create form.

```twig {"preview":true}
<div class="w-full max-w-2xl">
    <twig:ApiTokens
        idPrefix="api-tokens-empty"
        createAction="#"
        createToken="preview-only"
        :tokens="[]"
    />
</div>
```

## API Reference

### `<twig:ApiTokens>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `idPrefix` | `string` | _generated_ | Unique id prefix for form inputs, confirmation dialogs, and disabled-reason descriptions. |
| `title` | `string` | `'API tokens'` | The card title rendered as an `h2`. |
| `description` | `string` | `'Generate personal tokens to authenticate CLI tools and automated integrations.'` | Supporting explanation under the title. |
| `createdToken` | `string\|null` | `null` | Optional newly-created plaintext token shown once with a `CopyButton` immediately after generation. |
| `createdTokenTitle` | `string` | `'Copy your new token now'` | Heading shown above `createdToken` when present. |
| `createdTokenDescription` | `string` | `'Store this secret in your password manager or CI vault. It will not be shown again.'` | Warning shown alongside `createdToken` explaining it is shown once. |
| `tokens` | `array` | `[]` | Active tokens: `[{name, prefix?, scopes?, lastUsed?, expiresAt?, revokeAction?, revokeToken?}]`. |
| `expirations` | `array` | `[{value: '30d', label: '30 days'}, {value: '90d', label: '90 days'}, {value: '365d', label: '1 year'}, {value: 'never', label: 'No expiration'}]` | Expiration choices for the create form: `[{value, label}]`. |
| `createAction` | `string\|null` | `null` | Same-origin POST route creating a new token (relative path only, e.g. `path(...)`); requires `createToken`. |
| `createToken` | `string\|null` | `null` | CSRF token submitted with the create POST form. |
| `tokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in create and revoke POST forms. |
| `createLabel` | `string` | `'Generate token'` | Label of the create submit button. |
| `readOnly` | `boolean` | `false` | Disables token creation and revocation across the card. |
| `readOnlyReason` | `string` | `'API tokens cannot be changed here.'` | Explanation referenced via `aria-describedby` when `readOnly` is `true`. |
| `feedback` | `string\|null` | `null` | Optional safe feedback message shown in an `Alert` at the top of the card. |
| `feedbackVariant` | `'brand'\|'success'\|'danger'\|'warning'` | `'success'` | Visual style of the feedback alert. |
| `emptyTitle` | `string` | `'No active API tokens'` | Headline shown when `tokens` is empty. |
| `emptyDescription` | `string` | `'Generate a token above to authenticate requests against the API.'` | Supporting line shown when `tokens` is empty. |
