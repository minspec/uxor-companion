# Forgot Password

A card asking for an email address to send a password reset link, then confirming it was sent.

```twig {"preview":true}
<div class="w-full max-w-sm">
    <twig:ForgotPasswordForm :form="form" loginHref="#" />
</div>
```

## Installation

```bash
php bin/console ux:install forgot-password --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `card`, `alert`, `button`, `form-theme`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`, `symfony/validator:^8.2`

## Usage

`ForgotPasswordForm` applies the form theme (`form/uxor_layout.html.twig`, from the `form-theme` recipe) to its own form, so you do not need a `twig.form_themes` setting.

```php
// src/Controller/ResetPasswordController.php
#[Route('/forgot-password', name: 'app_forgot_password')]
public function request(Request $request): Response
{
    $form = $this->createFormBuilder()
        ->add('email', EmailType::class, ['constraints' => [new NotBlank(), new Email()]])
        ->getForm();
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // ... send the link (symfonycasts/reset-password-bundle), whether or not the account exists
        return $this->redirectToRoute('app_forgot_password', ['sent' => 1], Response::HTTP_SEE_OTHER);
    }

    return $this->render('reset_password/request.html.twig', [
        'form' => $form,
        'sent' => $request->query->getBoolean('sent'),
    ], new Response(null, $form->isSubmitted() ? 422 : 200));
}
```

The page below extends the `layouts` recipe's `auth.html.twig` (`ux:install layouts`); extend your own base template otherwise.

```twig
{# templates/reset_password/request.html.twig #}
{% extends 'layouts/auth.html.twig' %}

{% block title %}Forgot your password?{% endblock %}
{% block content %}
    <twig:ForgotPasswordForm :form="form" :sent="sent" loginHref="{{ path('app_login') }}" />
{% endblock %}
```

The confirmation never says whether the account exists, so the form cannot be used to find out who has one. Turbo Drive needs the redirect after a successful submit (and a 422 to show errors).

## API Reference

### `<twig:ForgotPasswordForm>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `form` | `Symfony\Component\Form\FormView` | _required_ | The form asking for the email address. |
| `sent` | `boolean` | `false` | Whether the reset link was sent: shows the confirmation instead of the form. |
| `title` | `string` | `'Forgot your password?'` | The card title, the page's `h1`. |
| `description` | `string` | `'Enter the email address of your account and we will send you a link to reset your password.'` | The line under the title. |
| `sentMessage` | `string` | `'If an account exists for that email address, a link to reset the password is on its way.'` | The confirmation shown once the link is sent. |
| `submitLabel` | `string` | `'Send the reset link'` | The label of the submit button. |
| `loginHref` | `string\|null` | `null` | The link back to the login page. A URL other than relative, http(s), mailto or tel renders `#`. |
