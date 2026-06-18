# Custom Admin Pages

Custom admin pages render application-owned Twig templates inside the LumineAdminBundle layout. Use them for reports, feature overviews and other screens that do not map to a CRUD resource.

## Declare a Page

Create an autowired, autoconfigured service extending `AbstractAdminPage`:

```php
namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;

#[AsAdminPage(
    route: '/features',
    title: 'page.features.title',
    label: 'page.features.label',
    icon: 'sparkles',
    order: 10,
    group: 'nav.group.configuration',
    role: 'ROLE_ADMIN',
)]
final class FeaturesPage extends AbstractAdminPage
{
    public function getTemplate(): string
    {
        return 'admin/features.html.twig';
    }

    public function getContext(): array
    {
        return ['release' => '1.0'];
    }
}
```

The page service is discovered when the application service namespace has autoconfiguration enabled. Routes must be static paths beginning with `/`; `/` and route parameters such as `{id}` are rejected. The generated route name is `admin_page_` followed by the normalized path, so `/reports/sales` becomes `admin_page_reports_sales`.

`label` falls back to `title`. `group` matches a navigation group label configured by the dashboard; an unmatched group creates a new sidebar section. `order` sorts pages relative to other custom pages. The icon name is exposed in sidebar markup through `data-page-icon` so applications can customize icon rendering without coupling the bundle to an icon package.

## Twig Template

Application templates should extend the bundle layout and use the provided `page` object:

```twig
{% extends '@LumineAdmin/layout.html.twig' %}

{% block title %}{{ page.title|trans }} — {{ admin.title }}{% endblock %}

{% block content %}
    <h1>{{ page.title|trans }}</h1>
    <p>Release {{ release }}</p>
{% endblock %}
```

The controller adds `page` and `navigationGroups` after calling `getContext()`. Those reserved keys cannot be overridden by page context. The bundle layout automatically appends the translated page title to its default breadcrumb; override the `breadcrumb` block only when the page needs a more detailed trail.

## Security

Every custom page requires the global `lumine_admin.security.guard_role`. When `role` is configured on `AsAdminPage`, the same Symfony role check controls both sidebar visibility and direct route access. Hiding a link is not the security boundary: direct access is independently denied with a 403 response.

Custom pages use GET-only routes. Mutating operations linked from a page remain application-owned controllers and must enforce their own authorization, CSRF and validation rules.
