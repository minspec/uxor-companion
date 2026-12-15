# Onboarding Checklist

A workspace setup card with an automatic completion `Progress` bar, ordered step items, guarded action links, and an optional CSRF-protected dismiss form.

```twig {"preview":true}
<div class="w-full max-w-2xl">
    <twig:OnboardingChecklist
        dismissAction="#"
        dismissToken="preview-only"
        :steps="[
            {title: 'Create your first workspace', description: 'Configure organization name and default region.', completed: true},
            {title: 'Connect a sign-in provider', description: 'Allow teammates to sign in with GitHub or Google.', completed: true},
            {title: 'Invite your team', description: 'Add collaborators and assign workspace roles.', href: '#', actionLabel: 'Invite team'},
            {title: 'Create an API token', description: 'Generate a scoped key for CI deployments.', href: '#', actionLabel: 'Generate key'}
        ]"
    />
</div>
```

## Installation

```bash
php bin/console ux:install onboarding-checklist --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `badge`, `button`, `card`, `progress`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `symfony/ux-icons:^3.9`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

Render at the top of a dashboard home page until the user completes or dismisses setup. Completion percentage and badge counts are derived automatically from `steps` entries with `completed: true`.

```twig
<twig:OnboardingChecklist
    :steps="onboardingSteps"
    :dismissAction="path('app_onboarding_dismiss')"
    :dismissToken="csrf_token('onboarding-dismiss')"
/>
```

Each step's `href` keeps relative, `http(s)`, `mailto`, or `tel` URLs; any other scheme renders `#`. `dismissAction` accepts relative same-origin paths only (such as `path(...)`) and requires `dismissToken`; rejecting or omitting either omits both the dismiss form and hidden token.

## API Reference

### `<twig:OnboardingChecklist>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `title` | `string` | `'Get started'` | The card title rendered as an `h2`. |
| `description` | `string\|null` | `'Complete these steps to finish configuring your workspace.'` | Supporting line under the title. |
| `steps` | `array` | `[]` | Checklist steps: `[{title, description?, completed?, href?, actionLabel?}]`. |
| `dismissAction` | `string\|null` | `null` | Optional same-origin POST route to dismiss the checklist (relative path only, e.g. `path(...)`); requires `dismissToken`. |
| `dismissToken` | `string\|null` | `null` | CSRF token submitted with the dismiss POST form. |
| `dismissTokenName` | `string` | `'_token'` | Hidden CSRF input name submitted in the dismiss POST form. |
| `dismissLabel` | `string` | `'Dismiss'` | Label of the dismiss button. |
