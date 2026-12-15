# Not Found

The content of a 404 (or any error) page: status, title, explanation and a way back.

```twig {"preview":true}
<twig:NotFound homeHref="#" />
```

## Installation

```bash
php bin/console ux:install not-found --kit=https://github.com/minspec/uxor:0.4.2
```

- **Recipes installed automatically:** `attributes`, `button`
- **Composer packages:** `symfony/framework-bundle:^8.2`, `twig/html-extra:^3.24.0`, `symfony/ux-twig-component:^3.9`, `tales-from-a-dev/twig-tailwind-extra:^1.3.0`

## Usage

In production, Symfony renders `templates/bundles/TwigBundle/Exception/error404.html.twig` for a 404. In dev, preview it at `/_error/404`. The page below extends the `layouts` recipe's `error.html.twig` (`ux:install layouts`); extend your own base template otherwise:

```twig
{# templates/bundles/TwigBundle/Exception/error404.html.twig #}
{% extends 'layouts/error.html.twig' %}

{% block title %}Page not found{% endblock %}
{% block content %}
    <twig:NotFound homeHref="{{ path('app_home') }}" />
{% endblock %}
```

For other errors, Symfony renders `templates/bundles/TwigBundle/Exception/error.html.twig`, where `status_code` holds the HTTP status. Extend the same layout and use this as its `content` block:

```twig
<twig:NotFound :status="status_code" title="Something went wrong" message="Please try again in a moment." homeHref="{{ path('app_home') }}">
    <twig:block name="actions"><twig:Button as="a" href="mailto:support@example.com" variant="outline">Contact support</twig:Button></twig:block>
</twig:NotFound>
```

## API Reference

### `<twig:NotFound>`

| Prop | Type | Default | Description |
| --- | --- | --- | --- |
| `status` | `int\|string` | `404` | The status code shown above the title. |
| `title` | `string` | `'Page not found'` | The title, the page's `h1`. |
| `message` | `string` | `'Sorry, we can’t find the page you’re looking for. It may have moved or never existed.'` | The explanation under the title. |
| `homeHref` | `string\|null` | `'/'` | The link of the main action. A URL other than relative, http(s), mailto or tel renders `#`. |
| `homeLabel` | `string` | `'Back to the homepage'` | The label of the main action. |

| Block | Description |
| --- | --- |
| `actions` | More actions next to the main one, e.g. a link to support. |
