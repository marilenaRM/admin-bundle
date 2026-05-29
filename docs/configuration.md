# Configuration Reference

## `admin.yaml` keys

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    title: 'Administration'      # Displayed in the navbar and browser <title>
    route_prefix: '/admin'       # URL prefix for all admin routes
    primary_color: 'indigo'      # Tailwind color name for buttons and accents
    dark_mode: false             # Static default — users can toggle at runtime

    security:
        guard_role: 'ROLE_ADMIN'   # Role required to access any admin page
        login_route: 'app_login'   # Route name for the login page redirect
```

### `title`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.title` | `'Administration'` | `string` |

Displayed in the sidebar header, page `<title>`, and flash messages.

### `route_prefix`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.route_prefix` | `'/admin'` | `string` |

Prefix for all auto-generated routes (`admin_dashboard`, `admin_resource_list`, etc.). Change it if `/admin` conflicts with an existing route.

### `primary_color`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.primary_color` | `'indigo'` | `string` |

Any Tailwind v4 color name: `blue`, `violet`, `emerald`, `rose`, etc. Used for primary buttons and focus rings.

### `dark_mode`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.dark_mode` | `false` | `bool` |

Static default loaded on first visit. Users can toggle dark mode at runtime; the choice is stored in `localStorage`.

### `security.guard_role`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.security.guard_role` | `'ROLE_ADMIN'` | `string` |

Minimum role required to access **any** admin page. Individual actions can require a stricter role via `->requireRole()`.

### Per-action permissions (resource-level)

Override `canCreate()`, `canEdit()`, `canDelete()`, or `canShow()` on your resource to apply action-level permissions. The return type is `bool|string`:

- `true` — allow (default)
- `false` — deny (403)
- `string` — require the given Symfony role

```php
// String role: simple delegation to Symfony's denyAccessUnlessGranted()
public function canDelete(): bool|string
{
    return 'ROLE_SUPER_ADMIN';
}

// Callable: inject Security via $this->security (autowired)
public function canEdit(): bool|string
{
    return $this->security->isGranted('ROLE_ADMIN')
        && $this->security->isGranted('IS_AUTHENTICATED_FULLY');
}
```

`$this->security` is automatically injected into every resource. Resource-level checks run before the action's `->requireRole()` when both are set.

### `security.login_route`

| Key | Default | Type |
|---|---|---|
| `lumine_admin.security.login_route` | `'app_login'` | `string` |

Route name used for the "Back to login" link and the access-denied redirect.

---

## Routes

Seven routes are generated automatically from `route_prefix`:

| Name | Path | Method | Action |
|---|---|---|---|
| `admin_dashboard` | `/admin` | GET | Dashboard |
| `admin_resource_list` | `/admin/{resourceSlug}` | GET | List (LiveComponent) |
| `admin_resource_new` | `/admin/{resourceSlug}/new` | GET/POST | Create |
| `admin_resource_export` | `/admin/{resourceSlug}/export` | GET | CSV export (`?format=xlsx` for Excel if `phpoffice/phpspreadsheet` is installed) |
| `admin_resource_show` | `/admin/{resourceSlug}/{id}` | GET | Detail |
| `admin_resource_edit` | `/admin/{resourceSlug}/{id}/edit` | GET/POST | Edit |
| `admin_resource_delete` | `/admin/{resourceSlug}/{id}/delete` | POST | Delete |
| `admin_resource_bulk` | `/admin/{resourceSlug}/bulk/{action}` | POST | Bulk action |

Import them in your app:

```yaml
# config/routes/admin.yaml
_admin:
    resource: '@LumineAdmin/config/routes.yaml'
```

---

## Dashboard

Extend `AbstractDashboard` and tag it with `#[AsService]` (autoconfiguration handles this automatically):

```php
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            StatsCard::new('Users', 142)->withDescription('Total registered'),
            StatsCard::new('Orders', 38)->withDescription('This month'),
            PieChart::new('Status')
                ->withData(['Active' => 120, 'Inactive' => 22])
                ->withColors(['#6366f1', '#e5e7eb']),
            LineChart::new('Revenue')
                ->withData(['Jan' => 4200, 'Feb' => 5800, 'Mar' => 7100])
                ->withColors(['#6366f1']),
        ];
    }
}
```

If no `AbstractDashboard` is registered, the dashboard falls back to a stats-cards grid (one card per resource with entity count).

## Navigation

Override `configureNavigation()` in your dashboard to customise the sidebar. Three item types are available: `NavigationGroup`, `NavigationLink`, and `NavigationSeparator`.

Resources can also display a **counter badge** in the sidebar by calling `setBadge()` in their constructor:

```php
use Doctrine\ORM\EntityManagerInterface;

final class OrderResource extends AbstractResource
{
    public function __construct()
    {
        parent::__construct();
        $this->setBadge(fn (EntityManagerInterface $em) => $em->getRepository(Order::class)->count(['status' => 'pending']));
    }
}
```

The badge is resolved on every page load and displayed conditionally (hidden when the count is 0). If the callback throws an exception, the badge is silently omitted.

### NavigationGroup

Groups sidebar resources under a labelled section header:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;

NavigationGroup::make('Catalogue')
    ->setIcon('package')
    ->add(ProductResource::class)
    ->add(CategoryResource::class),
```

Resources not added to any group are automatically rendered at the bottom of the sidebar without a section header. If `configureNavigation()` returns `[]` (the default), all resources are displayed as a flat list.

### NavigationLink

Renders an external link in the sidebar, opening in a new tab:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;

NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html'),
```

### NavigationSeparator

Inserts a horizontal divider line between sidebar items:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

NavigationSeparator::make(),
```

### Full example

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

final class AppDashboard extends AbstractDashboard
{
    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('Catalogue')
                ->setIcon('package')
                ->add(ProductResource::class)
                ->add(CategoryResource::class),
            NavigationGroup::make('Users')
                ->setIcon('users')
                ->add(UserResource::class),
            NavigationSeparator::make(),
            NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html'),
        ];
    }
}
```
