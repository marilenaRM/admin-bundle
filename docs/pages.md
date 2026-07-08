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

## `#[AdminAction]` — Existing Controller Methods in the Admin Layout

When you already have a controller and want to expose one of its actions inside the admin layout without rewriting the class, use `#[AdminAction]` on the method instead of creating a dedicated `AbstractAdminPage` subclass.

### Declare an Admin Action

Annotate any public method of an autoconfigured controller with `#[AdminAction]`:

```php
namespace App\Controller;

use Sensiolabs\LumineAdminBundle\Attribute\AdminAction;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class ReportController extends AbstractController
{
    #[AdminAction(
        routePath: '/sales-report',
        routeName: 'app_admin_sales_report',
    )]
    public function salesReport(): Response
    {
        return $this->render('admin/sales_report.html.twig', [
            'revenue' => 142_500,
        ]);
    }
}
```

The bundle automatically:
- Generates the route `app_admin_sales_report` at `{route_prefix}/sales-report`
- Enforces `lumine_admin.security.guard_role` on every request to this route
- Injects the `navigationGroups` Twig variable so the admin sidebar renders correctly

### Template

Extend the bundle layout as you would for any custom page:

```twig
{% extends '@LumineAdmin/layout.html.twig' %}

{% block title %}Sales Report — {{ admin.title }}{% endblock %}

{% block breadcrumb %}
    <a href="{{ path('admin_dashboard') }}">{{ admin.title }}</a>
    <span>/</span>
    <span class="font-medium">Sales Report</span>
{% endblock %}

{% block content %}
    <h1>Sales Report</h1>
    <p>Revenue: ${{ revenue|number_format }}</p>
{% endblock %}
```

### Attribute Reference

| Parameter | Type | Default | Description |
|---|---|---|---|
| `routePath` | `string` | — | Path relative to `route_prefix` (e.g. `/sales-report`) |
| `routeName` | `string` | — | Symfony route name |
| `routeMethod` | `string` | `'GET'` | HTTP method |
| `dashboard` | `string\|null` | `null` | Reserved for future per-dashboard scoping; leave `null` for all dashboards |

### Differences from `#[AsAdminPage]`

| | `#[AsAdminPage]` | `#[AdminAction]` |
|---|---|---|
| Target | Class | Method |
| Base class required | Yes (`AbstractAdminPage`) | No |
| Sidebar navigation | Yes (configurable) | No — not shown in sidebar |
| Use case | Dedicated admin screen | Existing controller action reused in admin |

## Cluster Landing Pages

A cluster landing page is an ordinary `#[AsAdminPage]` page used as a domain entry point: it lists a set of related resources with their record counts and links into each, before the user drills into a specific resource list. There is no dedicated base class — the pattern is just `AbstractAdminPage` plus `ResourceRegistry`.

### Example

`App\Admin\ShopClusterPage` groups the shop domain's resources behind a single `/shop` landing page:

```php
namespace App\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;

#[AsAdminPage(
    route: '/shop',
    title: 'page.shop.title',
    label: 'page.shop.label',
    icon: 'shopping-bag',
    order: 1,
    group: 'nav.group.catalog',
)]
final class ShopClusterPage extends AbstractAdminPage
{
    /** @var list<class-string> */
    private const RESOURCE_CLASSES = [
        ProductResource::class,
        OrderResource::class,
        CategoryResource::class,
        TagResource::class,
    ];

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly EntityManagerInterface $em,
    ) {}

    public function getTemplate(): string
    {
        return 'admin/shop_cluster.html.twig';
    }

    public function getContext(): array
    {
        $resources = [];
        foreach (self::RESOURCE_CLASSES as $class) {
            $resource = $this->registry->getByClass($class);
            if ($resource === null) {
                continue;
            }

            $resources[] = [
                'label' => $resource->getLabel(),
                'icon' => $resource->getIcon(),
                'slug' => $resource->getSlug(),
                'count' => $this->em->getRepository($resource->getEntityClass())->count([]),
            ];
        }

        return ['resources' => $resources];
    }
}
```

For each resource class, `getContext()` looks it up in `ResourceRegistry::getByClass()` and skips it silently if it is not registered, so the cluster stays resilient to resources being removed or renamed. The record count comes straight from the entity's repository via `EntityManagerInterface::getRepository()->count([])`.

### Template

The template renders one card per resource, linking to the standard resource list route with the resource's slug:

```twig
{% extends '@LumineAdmin/layout.html.twig' %}

{% block content %}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {% for resource in resources %}
            <a href="{{ path('admin_resource_list', {resourceSlug: resource.slug}) }}">
                <h2>{{ resource.label|trans }}</h2>
                <p>{{ resource.count }}</p>
            </a>
        {% endfor %}
    </div>
{% endblock %}
```

Because a cluster landing page is a normal `#[AsAdminPage]`, it inherits the same sidebar, breadcrumb, security (`role` + global `guard_role`) and GET-only constraints described above — nothing extra to configure.

## Rendering an Arbitrary Symfony Form with the Admin Theme

Custom pages and admin actions often need to render a plain Symfony `FormType` that is not tied to a resource — a report filter, a contact form, an import trigger. The bundle exposes its Tailwind input styling (text/textarea/choice/checkbox/radio/date/time/file/collection widgets, labels, help text and error lists, including `dark:` variants) as a standalone, public form theme so those forms look native to the admin backend without hand-styling every field.

### Scoped to One Form

Apply the theme to a single form in the template that renders it. If the `FormType` includes a `SubmitType` field (as in the example below), `form_widget(form)` renders the styled button too — no separate `<button>` markup needed:

```twig
{% form_theme form '@LumineAdmin/form_theme.html.twig' %}

{{ form_start(form, {action: path('app_admin_contact_submit'), method: 'post'}) }}
    {{ form_widget(form) }}
{{ form_end(form) }}
```

### Applied Globally

To style every form the application renders — not just admin pages — register the theme once in the application's Twig configuration instead:

```yaml
# config/packages/twig.yaml
twig:
    form_themes: ['@LumineAdmin/form_theme.html.twig']
```

`twig.form_themes` accumulates across bundles, so this is additive: it does not replace any theme another bundle (or the application itself) has already registered.

### Relationship to Resource Forms

This public theme is independent of the theme LumineAdminBundle uses internally to render resource `new`/`edit` forms (`@LumineAdmin/form/lumine_form_theme.html.twig`, wired automatically and only responsible for the bundle's own custom widgets such as tags, slug and password fields — resource field styling itself comes from `Field::getFormOptions()`, not a form theme block). Registering `@LumineAdmin/form_theme.html.twig` — globally or per-form — never affects resource CRUD screens.

### Building a Demo Contact Form Page

A full example lives in the demo application: a plain `FormType`, a controller with two `#[AdminAction]` methods (one `GET` for display, one `POST` for submission — the attribute only accepts a single HTTP method, so a form with both a display and a submit step needs one method per verb), and a template using the theme.

Registering the mutating action through `#[AdminAction]` too, instead of a plain application `#[Route]` on the same path, matters here for two reasons:

- Both routes end up registered by the bundle's own route loader, ahead of the generic `/{resourceSlug}` resource routes. A plain `#[Route]` on the same path would be registered later (via the application's own routing import) and get shadowed by those generic routes matching first.
- It automatically gets the `guard_role` check and `navigationGroups` injection from `AdminActionSubscriber` described above, so the controller does not need its own `#[IsGranted]`.

On successful submission the controller redirects (Post/Redirect/Get); on validation failure it re-renders the same template so the styled errors from `@LumineAdmin/form_theme.html.twig` stay visible.

- `App\Form\ContactRequestType` (`app/src/Form/ContactRequestType.php`)
- `App\Controller\ContactFormController` (`app/src/Controller/ContactFormController.php`)
- `app/templates/admin/contact_form.html.twig`
