# Dashboard Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

Dashboards define the admin landing page and the sidebar structure. A dashboard class extends `AbstractDashboard`, returns widgets from `configureWidgets()`, and can optionally return navigation items from `configureNavigation()` and shared filter definitions from `configureFilters()`.

```php
namespace App\Admin;

use App\Entity\Article;
use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

final class AppDashboard extends AbstractDashboard
{
    public function configureFilters(): array
    {
        return [
            DashboardFilter::make('start_date')
                ->withLabel('dashboard.filter.start_date')
                ->withType('date'),
            DashboardFilter::make('status')
                ->withLabel('dashboard.filter.status')
                ->withType('select')
                ->withOptions([
                    'draft' => 'Draft',
                    'published' => 'Published',
                ]),
        ];
    }

    public function configureWidgets(): array
    {
        return [
            StatsCard::make('Products')
                ->withValue(fn ($em) => $em->getRepository(Product::class)->count([]))
                ->withIcon('shopping-bag'),
            PieChart::make('Stock')
                ->withData(fn ($em) => [
                    'In stock' => $em->getRepository(Product::class)->count(['inStock' => true]),
                    'Out of stock' => $em->getRepository(Product::class)->count(['inStock' => false]),
                ]),
            LineChart::make('Published articles by month')
                ->withData(fn ($em) => $em->getRepository(Article::class)->countByMonth()),
            BarChart::make('Revenue')
                ->withData(['Jan' => 4200, 'Feb' => 5800, 'Mar' => 7100]),
        ];
    }

    public function configureNavigation(): array
    {
        return [
            NavigationGroup::make('Catalogue')
                ->setIcon('package')
                ->add(ProductResource::class),
            NavigationSeparator::make(),
            NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html'),
        ];
    }
}
```

Dashboard services are discovered through Symfony autoconfiguration. A typical application service configuration is:

```yaml
# config/services.yaml
App\Admin\:
    resource: '../src/Admin/'
    autowire: true
    autoconfigure: true
```

If no dashboard service is registered, the dashboard page falls back to a generated stats-card grid with one count card per registered resource.

## `AbstractDashboard`

`AbstractDashboard` is the public extension point for the dashboard page:

```php
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }

    public function configureNavigation(): array
    {
        return [];
    }
}
```

| Method | Description |
|---|---|
| `configureWidgets(): array` | Required. Return widget instances rendered on the dashboard page. |
| `configureNavigation(): array` | Optional. Return `NavigationGroup`, `NavigationLink`, `NavigationDashboard` and `NavigationSeparator` instances for the sidebar. |
| `configureFilters(): array` | Optional. Return `DashboardFilter` instances rendered as a GET filter bar above the widgets. |
| `getTitle(): string` | Optional. Page title shown above the widgets. Defaults to the `nav.dashboard` translation key. |
| `getSubtitle(): string` | Optional. Page subtitle shown under the title. Defaults to the `dashboard.subtitle` translation key. |
| `getShowcasedFeatures(): array` | Optional. See [Showcased Features](#showcased-features). |

Resource links are filtered for the current user through the `LUMINE_ADMIN_LIST` voter attribute. Empty resource groups are omitted after filtering; external links and separators are left unchanged. Direct list routes use the same decision.

Only the first registered dashboard service is used by the current registry.

### Title and Subtitle

Override `getTitle()` and `getSubtitle()` to customize the heading rendered above the dashboard widgets:

```php
final class AppDashboard extends AbstractDashboard
{
    public function getTitle(): string
    {
        return 'Sales overview';
    }

    public function getSubtitle(): string
    {
        return 'Key metrics for the current quarter';
    }

    public function configureWidgets(): array
    {
        return [];
    }
}
```

Both methods return plain strings; the template resolves them as follows:

- A value starting with `nav.` or `dashboard.` is translated in the **LumineAdminBundle** domain — this keeps the defaults (`nav.dashboard`, `dashboard.subtitle`) working when neither method is overridden.
- Any other value is translated in the application's default **`messages`** domain. When no matching key exists, the Symfony translator returns the value unchanged, so plain literals render as-is.

Recommended pattern for localized dashboards: declare app keys such as `dashboard_page.<slug>.title` / `dashboard_page.<slug>.subtitle` in your `translations/messages.*.yaml` files and return them from the overrides — the demo dashboards follow this scheme. Do **not** start an app key with the `dashboard.` prefix: it would be routed to the bundle domain and render as a raw key.

## Stats Cards

`StatsCard` displays one key metric.

```php
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

StatsCard::make('Users')
    ->withValue(142)
    ->withDescription('Total registered')
    ->withIcon('users');

StatsCard::make('Revenue growth')
    ->withValue('8.5%')
    ->withTrend(8.5);
```

| Method | Description |
|---|---|
| `StatsCard::make(string $label)` | Creates the card with its visible label. |
| `withValue(int|float|string|\Closure $value)` | Sets the value. A closure receives Doctrine's `EntityManagerInterface`. |
| `withDescription(string $description)` | Adds secondary text under the value when no trend is configured. |
| `withTrend(float $value)` | Displays a positive or negative percentage. |
| `withIcon(string $name)` | Displays a small icon label in the card. |

Dynamic values must resolve to `int`, `float` or `string`. Any other return type throws an `UnexpectedValueException`.

When the dashboard defines filters, `StatsCard` value closures and chart widget data closures receive the active `DashboardFilters` instance as an optional second argument.

The same `StatsCard` builder can be returned from `AbstractResource::configureListWidgets()`. Resource list cards receive `ResourceListState`, not `DashboardFilters`, and are recalculated with the list's active search and filters. See the [resource reference](resources.md#list-widgets).

## Chart Widgets

`PieChart`, `LineChart` and `BarChart` share the same builder shape:

```php
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;

PieChart::make('Articles by status')
    ->withData([
        'Draft' => 12,
        'Published' => 48,
        'Archived' => 7,
    ])
    ->withColors(['#6b7280', '#10b981', '#ef4444']);
```

| Widget | Rendered chart type | Typical use |
|---|---|---|
| `PieChart` | `pie` | Distribution by status, category or segment. |
| `LineChart` | `line` | Time series and trends. |
| `BarChart` | `bar` | Comparison across labels. |

| Method | Description |
|---|---|
| `::make(string $label)` | Creates the widget with its visible label. |
| `withData(array|\Closure $data)` | Sets a `label => value` array. A closure receives Doctrine's `EntityManagerInterface`. |
| `withColors(array $colors)` | Sets chart colors. If omitted, the bundled chart controller uses default colors. |

Chart rendering uses Chart.js through the bundled Stimulus chart controller. Install Chart.js in the consuming application importmap when chart widgets are used:

```bash
php bin/console importmap:require chart.js
```

## Dynamic Doctrine Callbacks

`StatsCard`, `PieChart`, `LineChart` and `BarChart` accept closures for dynamic data. The bundle resolves these closures on the dashboard request and passes the Doctrine entity manager:

```php
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Article;
use App\Entity\Order;

StatsCard::make('Pending orders')
    ->withValue(fn (EntityManagerInterface $em) => $em->getRepository(Order::class)->count(['status' => 'pending']));

LineChart::make('Published articles')
    ->withData(fn (EntityManagerInterface $em) => $em->getRepository(Article::class)->countByMonth(12));
```

Return chart data as an associative array where keys become labels and values become data points:

```php
[
    'Jan' => 42,
    'Feb' => 58,
    'Mar' => 71,
]
```

Keep dashboard callbacks query-focused. Put reusable aggregation logic in repositories or dedicated application services instead of building complex business rules in the dashboard class.

## Dashboard Filters

Use `DashboardFilter` to describe the controls rendered above the dashboard widgets:

```php
use App\Entity\OrderStatus;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;

public function configureFilters(): array
{
    return [
        DashboardFilter::make('start_date')
            ->withLabel('Start date')
            ->withType('date'),
        DashboardFilter::make('status')
            ->withLabel('Status')
            ->withType('select')
            ->withOptions(OrderStatus::class),
    ];
}
```

| Method | Description |
|---|---|
| `DashboardFilter::make(string $name)` | Creates a new filter definition. |
| `withLabel(string $label)` | Sets the visible label. Use translation keys if you want the filter bar localized. |
| `withType(string $type)` | Sets the HTML input type. `select` renders a `<select>`, other values render a text-style input. |
| `withOptions(array|\Closure|class-string<BackedEnum> $options)` | Supplies select options. Enum class strings are expanded into `value => label` pairs. |
| `withPlaceholder(string $placeholder)` | Sets the input placeholder for non-select filters. |

The dashboard controller exposes the submitted values through `DashboardFilters`. Values are read from the `df[...]` query-string namespace and only declared filters are kept.

## Table Widgets

Extend `AbstractTableWidget` to show the latest records from a resource.

```php
namespace App\Admin;

use App\Entity\OrderStatus;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class RecentOrdersWidget extends AbstractTableWidget
{
    public function getLabel(): string
    {
        return 'Recent orders';
    }

    protected function configureResource(): string
    {
        return OrderResource::class;
    }

    protected function configureLimit(): int
    {
        return 5;
    }

    public function configureColumns(): array
    {
        return [
            TextField::make('customer.name')->setLabel('Customer'),
            MoneyField::make('total')->setLabel('Total')->setCurrency('EUR'),
            EnumField::forEnum('status', OrderStatus::class)->setLabel('Status'),
        ];
    }
}
```

Then return the widget from the dashboard:

```php
public function configureWidgets(): array
{
    return [
        new RecentOrdersWidget(),
    ];
}
```

| Method | Description |
|---|---|
| `configureResource(): string` | Return the resource class used to resolve the entity class and detail route. |
| `configureLimit(): int` | Maximum number of rows. |
| `configureColumns(): array` | Return field instances used to render table columns. Property paths are read through Symfony PropertyAccess. |
| `getLabel(): string` | Optional override for the panel label. The default removes the `Widget` suffix from the class name. |

Custom table widgets may inspect the active dashboard filter state through the protected `getDashboardFilters()` helper after `resolveRows()` has run.

The table widget resolves the resource through the bundle registry, orders rows by the entity identifier in descending order, and links each row to `admin_resource_show`. If the configured resource is not registered, the widget renders no rows.

## Custom Widgets

`configureWidgets()` accepts two forms for each entry:

- **Plain object** — any instance of `WidgetInterface` constructed directly.
- **Class-string** — a FQCN string of a class implementing `WidgetInterface`. The bundle resolves it from the Symfony DI container, so the class is fully autowired and can declare any dependencies in its constructor.

### Plain object (no DI)

Use this when the widget has no Symfony service dependencies:

```php
namespace App\Admin\Widget;

use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;

final class KpiWidget implements WidgetInterface
{
    public function getType(): string
    {
        return 'kpi';
    }

    public function getLabel(): string
    {
        return 'Key Performance Indicators';
    }

    public function getTemplate(): string
    {
        return 'admin/widgets/kpi.html.twig';
    }
}
```

Return the instance directly from `configureWidgets()`:

```php
public function configureWidgets(): array
{
    return [
        new KpiWidget(),
    ];
}
```

### Service widget with DI (class-string)

When the widget needs Symfony services (a repository, an HTTP client, a mailer, etc.), declare them in the constructor and return the class name instead of an instance:

```php
namespace App\Admin\Widget;

use App\Repository\OrderRepository;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;

final class PendingOrdersWidget implements WidgetInterface
{
    private int $count = 0;

    public function __construct(private readonly OrderRepository $orders)
    {
    }

    public function getCount(): int { return $this->count; }

    public function getType(): string { return 'pending_orders'; }
    public function getLabel(): string { return 'Pending orders'; }
    public function getTemplate(): string { return 'admin/widgets/pending_orders.html.twig'; }
}
```

Return the FQCN from `configureWidgets()`:

```php
public function configureWidgets(): array
{
    return [
        PendingOrdersWidget::class,   // resolved from the container with DI
    ];
}
```

The bundle resolves class-strings from a tagged service locator (`lumine_admin.widget`). Any class implementing `WidgetInterface` that is registered in the Symfony service container (via autowiring or explicit definition) is eligible. The class must use its FQCN as service ID, which is the default for all autowired services.

`getTemplate()` returns the Twig template path used to render the widget. Bundle widgets use the `@LumineAdmin/components/widgets/` prefix; custom widgets can point to any application template. The template receives the widget instance as `widget`.

### Resolving data at request time

If your custom widget needs to query the database at request time, implement `ResolvableWidgetInterface`. This works for both plain objects and class-string services:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\ResolvableWidgetInterface;

final class KpiWidget implements ResolvableWidgetInterface
{
    private int $total = 0;

    public function resolve(EntityManagerInterface $em, ?DashboardFilters $filters): void
    {
        $this->total = $em->getRepository(Order::class)->count([]);
    }

    public function getTotal(): int { return $this->total; }

    // ... getType(), getLabel(), getTemplate()
}
```

The controller calls `resolve()` before rendering; the template can then read resolved values from the widget.

## Navigation

Override `configureNavigation()` to control the sidebar. Return navigation value objects in the order they should appear:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;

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
```

If `configureNavigation()` returns an empty array, all resources are rendered as a flat sidebar group using their resource order. When at least one group is configured, registered resources that are not added to a group are appended in an unlabeled group. Duplicate resource classes or resources already added to an earlier group are ignored.

### Navigation Groups

`NavigationGroup` groups resource links under a sidebar heading:

```php
NavigationGroup::make('Commerce')
    ->setIcon('shopping-cart')
    ->add(OrderResource::class);
```

| Method | Description |
|---|---|
| `NavigationGroup::make(string $label)` | Creates a group with a visible label. |
| `setIcon(string $icon)` | Stores an icon name for the group. |
| `add(string $resourceClass)` | Adds a resource class to the group. |
| `collapsible(bool $openByDefault = true)` | Makes the group expandable/collapsible in the sidebar. |
| `isCollapsible(): bool` | Whether the group was made collapsible. |
| `isOpenByDefault(): bool` | The initial open state passed to `collapsible()`. |

The current sidebar template renders group labels and resource links. Resource icons come from `#[AsAdminResource]`; group icon storage is part of the public value object, but current markup may not display it.

#### Collapsible groups

Call `collapsible()` to let users expand or collapse a group in the sidebar:

```php
NavigationGroup::make('Commerce')
    ->setIcon('shopping-cart')
    ->add(OrderResource::class)
    ->add(InvoiceResource::class)
    ->collapsible(openByDefault: false);
```

Without `collapsible()`, the group renders as a static, always-expanded section — this is the default and remains backward compatible with existing dashboards.

When collapsible, the group is driven by the `lumine-nav-group` Stimulus controller:

- The open/closed state is persisted to `localStorage`, so it survives page navigation.
- The group auto-expands, regardless of its stored or default state, when one of its resources is the currently active page.
- The expand/collapse transition is skipped when the user has `prefers-reduced-motion` enabled.

### Navigation Links

`NavigationLink` renders an external link that opens in a new tab:

```php
NavigationLink::make('Documentation', 'https://symfony.com/doc/current/index.html');
```

Only `http` and `https` URLs are accepted. Other schemes throw an `InvalidArgumentException`.

### Navigation Dashboards

`NavigationDashboard` renders a type-safe sidebar link to another dashboard, referenced by class name instead of a hardcoded URL:

```php
use Sensiolabs\LumineAdminBundle\Navigation\NavigationDashboard;

NavigationDashboard::make(SalesDashboard::class, 'Sales');
```

| Method | Description |
|---|---|
| `NavigationDashboard::make(string $dashboardClass, ?string $label = null)` | Creates a link to the given `AbstractDashboard` subclass. `$label` overrides the target dashboard's own label when set. |
| `getDashboardClass(): string` | Returns the target dashboard class. |
| `getCustomLabel(): ?string` | Returns the label override, or `null` to fall back to the target dashboard's label. |

The link URL is generated from the target dashboard's `#[AsDashboard(slug:)]`. The item is rendered with `aria-current="page"` when the target dashboard is the one currently being viewed.

### Navigation Separators

`NavigationSeparator` inserts a divider between sidebar items:

```php
NavigationSeparator::make();
```

## Navigation Badges

Resource subclasses can display a counter badge in the sidebar by calling the protected badge methods from their constructor:

```php
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class ProductResource extends AbstractResource
{
    public function __construct()
    {
        parent::__construct();

        $this->setBadge(fn (EntityManagerInterface $em) => $em->getRepository(Product::class)->count(['inStock' => false]));
        $this->setBadgeColor('red');
    }
}
```

| Method | Description |
|---|---|
| `setBadge(callable $callback)` | Sets a callback resolved with `EntityManagerInterface` on page render. The result is cast to `int`. |
| `setBadgeColor(string $color)` | Sets the badge color name. |

Badges with value `0` or less are not displayed. If the callback throws an exception, the badge resolves to `0` and is omitted.

The bundled sidebar currently maps these color names to CSS classes: `primary`, `red`, `green`, `yellow` and `gray`. Any other value falls back to the primary color.

## Showcased Features

Override `getShowcasedFeatures()` to list the bundle capabilities a dashboard demonstrates:

```php
final class AppDashboard extends AbstractDashboard
{
    public function getShowcasedFeatures(): array
    {
        return [
            ['key' => 'stats_card_trend', 'label' => 'Stats card trend indicator', 'doc' => '/docs/dashboard.html#stats-cards'],
            ['key' => 'dashboard_filters', 'label' => 'dashboard.showcase.filters'],
        ];
    }

    public function configureWidgets(): array
    {
        return [];
    }
}
```

Each entry is an associative array:

| Key | Description |
|---|---|
| `key` | Required. Stable identifier for the feature. |
| `label` | Required. Translatable label — a translation key or literal text. |
| `doc` | Optional. URL to the related documentation page. |

When the list is non-empty and the `lumine_admin.showcase_features` configuration flag is enabled, a "Demonstrated features" callout renders atop the dashboard page. The default implementation returns `[]`, which renders no callout, so the hook is fully backward compatible. See the [configuration reference](configuration.md) for the flag and the [resource reference](resources.md) for the equivalent hook on `AbstractResource`.

## Current Limitations

- Multiple dashboards can coexist, each accessible at its own slug via `#[AsDashboard(slug:)]`; the first registered dashboard with `default: true` is the home page.
- Widget closures on `StatsCard` and chart widgets receive only `EntityManagerInterface` and `DashboardFilters`. Widgets that need other services should be implemented as service widgets (class-string) with constructor injection.
- Table widgets currently order by the resource entity identifier descending and do not expose custom query hooks.
- Chart widgets require Chart.js to be available to the consuming application frontend.
- Navigation links are external only; use resource groups for generated admin links.
