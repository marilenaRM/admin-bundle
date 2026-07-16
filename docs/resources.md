# Resource Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

Resources are the main extension point of LumineAdminBundle. A resource maps one Doctrine entity class to one admin section and declares the fields, actions, filters, permissions and optional workflows available for that entity.

## Resource Lifecycle

Create a class that extends `AbstractResource`, register it as an autowired/autoconfigured service, and optionally add `#[AsAdminResource]` metadata:

```php
namespace App\Admin;

use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Products', slug: 'product', icon: 'shopping-bag', order: 10, perPage: 25)]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name')->setSearchable()->setSortable(),
            MoneyField::make('price')->setCurrency('EUR')->setSortable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }
}
```

With the default route prefix, this resource is available at `/admin/product`.

If the attribute is omitted or partial:

- `label` falls back to the resource class name without the `Resource` suffix plus `s`.
- `slug` falls back to the lowercased entity short class name.
- `icon` defaults to `squares-2x2`.
- `order` defaults to `0`.
- `perPage` defaults to `15`.

Resource slugs must be unique across all registered admin resources. If two resources resolve to the same slug, the bundle fails during resource registry initialization and reports both conflicting resource classes.

The resource list uses `perPage` as its page size. For static configuration, set it on the attribute:

```php
#[AsAdminResource(label: 'Products', perPage: 50)]
final class ProductResource extends AbstractResource
{
    // ...
}
```

Override `getPerPage()` when the value must be derived in PHP:

```php
public function getPerPage(): int
{
    return 25;
}
```

The resolved value must be greater than zero.

## Live polling

Call `poll()` in the resource constructor to enable automatic list refresh:

```php
public function __construct()
{
    parent::__construct();
    $this->poll(30_000); // refresh every 30 seconds
}
```

The interval is specified in milliseconds and must be **at least 5000 ms** (5 seconds). Passing a lower value throws `\InvalidArgumentException`.

When polling is active, a pause/resume button appears automatically in the list toolbar. The button shows the refresh interval when polling is running, and a resume icon when paused. The `pollPaused` state is not persisted in the URL.

### What is preserved across poll re-renders

- **Pagination, filters, sort, tab, search query** — stored as `#[LiveProp(url: true)]`, fully preserved.
- **Bulk selection** — table rows have stable `id="row-{id}"` attributes so idiomorph matches them by entity ID (not position); the `lumine-bulk` controller re-applies selections via `checkboxTargetConnected`.
- **Open modals** — the `<dialog>` element has `data-skip-morph` while open, so idiomorph skips morphing it. The attribute is removed when the modal closes.

### Performance guards

- Minimum interval: 5000 ms.
- Polling stops automatically when the component is disconnected from the DOM (browser tab hidden, navigated away).
- Do not enable polling on resources with expensive queries or very large data sets without measuring the impact.

## Mercure Topics

Call `mercure()` in the resource constructor, or declare `mercureTopics` on `#[AsAdminResource]`, to enable live updates instead of polling:

```php
public function __construct()
{
    parent::__construct();
    $this->mercure('products/updates');
}
```

```php
#[AsAdminResource(label: 'Products', mercureTopics: ['products/updates'])]
final class ProductResource extends AbstractResource
{
    // ...
}
```

`getMercureTopics()` returns the topics passed to `mercure()` when set; otherwise it falls back to the attribute's `mercureTopics`. Both paths share the same guards:

- Requires the Mercure hub: throws `\LogicException` if `symfony/mercure-bundle` (or `symfony/ux-mercure`) is not installed.
- Cannot be combined with `poll()` on the same resource: calling `poll()` after `mercure()`/`mercureTopics`, or vice versa, throws `\LogicException`. Choose one refresh strategy per resource.

`mercure()` additionally throws `\InvalidArgumentException` when called with no topics.

Autodiscovery depends on normal Symfony service registration. A typical application uses:

```yaml
# config/services.yaml
App\Admin\:
    resource: '../src/Admin/'
    autowire: true
    autoconfigure: true
```

## Required Methods

### `getEntityClass()`

Return the Doctrine entity FQCN managed by the resource:

```php
public function getEntityClass(): string
{
    return Product::class;
}
```

The bundle uses this class for repositories, metadata, form binding, list counts, generated CRUD screens and default `findDataItem()` lookup.

### `getEntityLabel()`

The generated detail and edit pages display `getEntityLabel(object $entity)` in their page title and header. The default implementation uses the entity `__toString()` value when available and non-empty. If there is no useful string representation, it tries common business getters such as `getName()`, `getTitle()`, `getLabel()`, `getNumber()`, `getCode()`, `getReference()` and `getEmail()`, then falls back to `#` plus `getEntityIdentifier()`.

Override it when the useful business label is not the entity string representation:

```php
public function getEntityLabel(object $entity): string
{
    return sprintf('Order %s', $entity->getNumber());
}
```

### `getEntityIdentifier()`

Generated record links use `getEntityIdentifier(object $entity)` when building detail, edit, delete, restore, modal and relation URLs. The default implementation calls `getId()`. Override it when the public admin identifier is stored in another property, such as a UUID, code or slug:

```php
public function getEntityIdentifier(object $entity): string|int
{
    return $entity->getCode();
}
```

Pair custom identifiers with `findDataItem()` when Doctrine's default repository `find()` cannot resolve the route value.

### `configureFields()`

Return a `FieldCollection` containing fields and optional layout objects:

```php
public function configureFields(): FieldCollection
{
    return FieldCollection::make([
        TextField::make('name')
            ->setLabel('Name')
            ->setSearchable()
            ->setSortable(),
        MoneyField::make('price')
            ->setCurrency('EUR')
            ->setSortable(),
    ]);
}
```

Fields drive the list, detail and form views. Field visibility methods such as `hideOnIndex()`, `hideOnForm()`, `onlyOnDetail()` and role-based visibility affect UI rendering only. They are not a security boundary; use resource or action permissions for authorization.

By default, fields also drive the detail page. Override `configureInfolist()` to define a dedicated read-only detail layout while keeping `configureFields()` for lists and forms. See the [Infolist reference](infolists.md).

Index fields marked with `toggleable()` appear in the list's **Columns** menu. The browser stores hidden field names per resource; this client preference does not change server-side search, sorting, filtering or exports. Without JavaScript or usable client storage, the server-rendered fallback shows all authorized list fields.

Searchable fields use a case-insensitive `LIKE` query. User-entered `%` and `_` characters are escaped and matched literally instead of acting as SQL wildcards.

For the complete field list, see the [Field reference](fields.md).

### `configureActions()`

Return the primary CRUD and data actions enabled for the resource:

```php
public function configureActions(): ActionCollection
{
    return ActionCollection::make([
        CreateAction::make(),
        ShowAction::make(),
        EditAction::make(),
        DeleteAction::make(),
        ExportAction::make()->withFormats(['csv', 'xlsx']),
        ImportAction::make()->withColumns(['name', 'email'])->withHandler($handler),
    ]);
}
```

An action must be configured before its route can be used. For example, `admin_resource_edit` exists globally, but a resource without `EditAction::make()` denies edit access.

Action-level roles can be added with `->requireRole('ROLE_NAME')`. Symfony voters receive the resource and optional record for CRUD, import/export and restore as described below.

## Optional Hooks

### Showcased features

Override `getShowcasedFeatures(): array` to list the bundle capabilities a resource's pages demonstrate:

```php
public function getShowcasedFeatures(): array
{
    return [
        ['key' => 'mercure', 'label' => 'Live updates via Mercure', 'doc' => 'resources.md#mercure-topics'],
        ['key' => 'bulk_actions', 'label' => 'admin.showcase.bulk_actions'],
    ];
}
```

Each descriptor is an associative array with a stable `key`, a translatable `label` (translation key or literal text), and an optional `doc` URL to the related documentation page. The default implementation returns `[]`.

When the `lumine_admin.showcase_features` flag is enabled, the returned descriptors render a "Demonstrated features" callout on the resource's pages. An empty list renders no callout, so the hook is fully backward compatible. See the [`showcase_features` configuration reference](configuration.md#showcase_features) for enabling the flag; it is intended for demo/dev environments only.

### Form options and validation groups

Override `configureFormOptions(string $operation): array` to pass extra options to `createForm()` for every form built by the resource. The `$operation` value is one of `'create'`, `'edit'`, `'modal_create'`, or `'modal_edit'`.

The returned array is merged with the base form options before the form builder is created. This lets you set `validation_groups`, `attr`, `constraints`, or any other Symfony Form option per-operation:

```php
public function configureFormOptions(string $operation): array
{
    return match ($operation) {
        'create' => ['validation_groups' => ['Default', 'create']],
        'edit'   => ['validation_groups' => ['Default', 'edit']],
        default  => [],
    };
}
```

To pair this with your entity, add constraint groups in your entity class:

```php
use Symfony\Component\Validator\Constraints as Assert;

class Product
{
    #[Assert\NotBlank(groups: ['create'])]
    public ?string $sku = null;

    #[Assert\Length(max: 255)]
    public string $name = '';
}
```

The default implementation returns `[]`, which leaves the form options unchanged. Any key in the returned array is overridden by built-in options such as `attr` (to preserve `novalidate`), so avoid conflicts with those keys.

### Detail infolist

Override `configureInfolist()` to separate the read-only detail page from form fields:

```php
use Sensiolabs\LumineAdminBundle\Infolist\BadgeEntry;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;
use Sensiolabs\LumineAdminBundle\Infolist\Infolist;
use Sensiolabs\LumineAdminBundle\Infolist\Section;

public function configureInfolist(): ?Infolist
{
    return Infolist::make([
        Section::make('Product', [
            TextEntry::make('name'),
            BadgeEntry::make('status')->colors([
                'published' => 'green',
                'draft' => 'gray',
            ]),
        ])->columns(2),
    ]);
}
```

The default implementation returns `null`. In that case, the show page preserves the existing `configureFields()` rendering. Returning an `Infolist` opts the resource into the dedicated entry renderer. Entries resolve PropertyAccess paths against the record and may use state or formatting callbacks for computed presentation.

See [Infolists](infolists.md) for sections, entry types, placeholders, repeated data, security and migration guidance.

### Filters

Override `configureFilters()` to add the filter bar on the list page:

```php
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\QueryBuilderFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;

public function configureFilters(): FilterCollection
{
    return FilterCollection::make([
        TextFilter::make('name'),
        BooleanFilter::make('inStock'),
        NumberRangeFilter::make('price')->setLabel('Price'),
        QueryBuilderFilter::make('advanced')
            ->addTextField('name')
            ->addBooleanField('inStock')
            ->addNumberField('price'),
    ]);
}
```

Filters are applied to the query returned by `findDataCollection()`. The default filter alias is `e`; filters keeping that default are automatically rewritten to the detected root alias of the resource query before being applied. Call `setAlias()` explicitly on a filter to use a specific alias and bypass the rewrite.

`QueryBuilderFilter` is opt-in and exposes only resource-whitelisted fields and built-in operators. Browser state is validated against that configuration and values are parameterized before Doctrine executes the query. See the [Filter reference](filters.md#querybuilderfilter) for its supported types and limits.

### List Widgets

Override `configureListWidgets()` to display metric cards between the resource heading and the list controls. The hook returns `StatsCard` instances:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Resource\ResourceListState;

public function configureListWidgets(): array
{
    return [
        StatsCard::make('Total products')
            ->withValue(function (EntityManagerInterface $em, ResourceListState $state): int {
                $qb = $this->buildFilteredQueryBuilder($em, $this->configureFields(), $state->toCriteria());
                $alias = $qb->getRootAliases()[0];

                return (int) $qb->select(sprintf('COUNT(%s)', $alias))
                    ->resetDQLPart('orderBy')
                    ->getQuery()
                    ->getSingleScalarResult();
            }),
    ];
}
```

Dynamic values receive `EntityManagerInterface` and the current `ResourceListState`. Its search, filters and soft-delete flag follow LiveComponent rerenders, so cards stay aligned with the visible rows. `toCriteria()` can be passed directly to `buildFilteredQueryBuilder()`; sorting and pagination are intentionally excluded because aggregate cards describe the complete filtered result set. `getActiveTab()` is reserved for table scopes and currently returns `null` until a tab API is configured.

List widgets reuse the visual `StatsCard` builder, but they are configured on one resource and react to that list. Dashboard widgets are configured on `AbstractDashboard`, may combine unrelated resources and receive `DashboardFilters` instead.

### Table Grouping

Override `configureTableGroups()` to let users group list rows by a field value. The list component exposes `groupBy` and `groupDir` LiveProps; when a valid group is active, rows are sorted and separated by labelled header rows.

```php
use Sensiolabs\LumineAdminBundle\Table\TableGroup;
use Sensiolabs\LumineAdminBundle\Table\TableGroupCollection;

public function configureTableGroups(): TableGroupCollection
{
    return TableGroupCollection::make([
        TableGroup::make('status')->setLabel('Status'),
        TableGroup::make('publishedAt')->setLabel('Publication date'),
    ]);
}
```

A field can only be used as a group if it implements `GroupableFieldInterface` (currently `TextField`, `DateField`, `EnumField`) **and** has been made groupable via `->groupable()`:

```php
EnumField::forEnum('status', ArticleStatus::class)->groupable(),
DateField::make('publishedAt')->groupable(),
```

`TableGroup::make(string $field)` accepts the same property path as `configureFields()`. The `setLabel()` value is used as the group-selector label. Row group labels are formatted by the field itself (e.g. `DateField` renders `dd/mm/yyyy`; `EnumField` renders `->label()`). Groups can be sorted ascending or descending; the default is ascending.

### Column Summaries

Call `summarize()` on an index-visible `NumberField` or `MoneyField` to add page and filtered-total aggregates to the table footer:

```php
use Sensiolabs\LumineAdminBundle\Table\TableSummary;

MoneyField::make('totalPrice')
    ->setCurrency('EUR')
    ->summarize(TableSummary::sum());
```

The default operation is `sum`; `avg`, `min`, `max` and `count` are also available through `TableSummary` factories or their lowercase string names. A summary follows the resource query, search, filters and soft-delete state. Hidden/non-index fields do not produce a footer value. Summary rows are not included in exports.

### Table Grouping

Mark index-visible fields with `->groupable()` to expose a **Group by** selector on the list page:

```php
use Sensiolabs\LumineAdminBundle\Field\DateField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\RelationField;

public function configureFields(): FieldCollection
{
    return FieldCollection::make([
        DateField::make('createdAt')->groupable(),
        EnumField::forEnum('status', OrderStatus::class)->groupable(),
        RelationField::forEntity('customer', Customer::class)->groupable(),
    ]);
}
```

To override the label shown for a group, use `configureTableGroups()` on the resource:

```php
use Sensiolabs\LumineAdminBundle\Table\TableGroup;
use Sensiolabs\LumineAdminBundle\Table\TableGroupCollection;

public function configureTableGroups(): TableGroupCollection
{
    return TableGroupCollection::make([
        TableGroup::make('createdAt')->withLabel('Order date'),
    ]);
}
```

`configureTableGroups()` is label-override only — any field marked `->groupable()` is always available in the selector regardless of whether it is listed in the collection. The `withLabel()` entry is used only when the field name matches.

The active group and direction are persisted in the URL via `groupBy` and `groupDir` query params (writable `url: true` LiveProps). Switching groups resets pagination to page 1. Grouping is independent of tabs, sort, filters and soft-delete.

> **Summaries per group** are not yet implemented — the column-summary footer shows page-wide totals only. Export always produces a flat file.

### Bulk Actions

Override `configureBulkActions()` to enable actions on selected rows:

```php
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;

public function configureBulkActions(): BulkActionCollection
{
    return BulkActionCollection::make([
        BulkDeleteAction::make(),
    ]);
}
```

Bulk actions are submitted through `admin_resource_bulk`, require a valid CSRF token, and may define a role with `->requireRole()`. Custom `BulkAction` handlers may use `validateUsing()`, `before()` and `after()`; see the [action lifecycle contract](actions.md#business-action-lifecycle).

### Row Actions

Override `configureRowActions()` to add links per row:

```php
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;

public function configureRowActions(): RowActionCollection
{
    return RowActionCollection::make([
        RowAction::make('show_product')
            ->setLabel('Details')
            ->setRoute('admin_resource_show', fn (object $entity) => [
                'resourceSlug' => 'product',
                'id' => $entity->getId(),
            ]),
    ]);
}
```

Row actions generate URLs only. If they point to a protected route, the target route is still responsible for authorization.

### Modal Actions

Override `configureModalActions()` for record-level forms submitted from the list:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;

public function configureModalActions(): ModalActionCollection
{
    return ModalActionCollection::make([
        ModalAction::make('applyDiscount')
            ->setLabel('Apply discount')
            ->form([
                NumberField::make('percent')->setMin(1)->setMax(100),
            ])
            ->validateUsing(static fn (object $record): ?string => $record->getPrice() <= 0
                ? 'A discount requires a positive price.'
                : null)
            ->handle(static function (object $record, array $data, EntityManagerInterface $em): void {
                $record->applyDiscount((int) $data['percent']);
            }),
    ]);
}
```

Modal actions may define `->requireRole()`. The controller checks the configured action and its role, loads the record, applies `LUMINE_ADMIN_EDIT` unless explicitly skipped, then executes lifecycle validation, hooks and the callback transactionally on valid submission. See the [action lifecycle contract](actions.md#business-action-lifecycle).

### Relation Managers

Override `configureRelationManagers()` to render related-record CRUD on the detail page:

```php
public function configureRelationManagers(): array
{
    return [OrderItemRelationManager::class];
}
```

Relation managers extend `AbstractRelationManager` and define their own `configureFields()`, `configureActions()` and relationship name:

```php
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager;

final class OrderItemRelationManager extends AbstractRelationManager
{
    protected string $relationship = 'items';

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('productName'),
            NumberField::make('quantity'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }
}
```

Relation routes accept any non-slash parent and related identifier segment. Edit and delete assert that the related record belongs to the parent before applying changes.

### Global Search

Resources are not globally searchable by default. Enable global search explicitly:

```php
public function isGloballySearchable(): bool
{
    return true;
}

public function configureGlobalSearchFields(): array
{
    return ['name', 'description'];
}
```

Global search queries the configured fields with a case-insensitive `LIKE`, independently of the database collation. It excludes soft-deleted records, limits each resource to five results and links results to `admin_resource_show`. The first configured field is used as the result label.

Global search checks `LUMINE_ADMIN_LIST` for each resource and `LUMINE_ADMIN_VIEW` for each returned record.

## Permissions

Every admin page first requires `lumine_admin.security.guard_role`. Resource methods then provide per-resource and per-record authorization.

### Resource-Level Permissions

For simple fallback rules, override `canCreate()`, `canEdit()`, `canDelete()` and `canShow()`. For domain rules or application overrides, register a higher-priority Symfony voter using `AdminPermission` and `AdminAuthorizationSubject`:

```php
public function canDelete(): bool|string
{
    return 'ROLE_SUPER_ADMIN';
}

public function canEdit(): bool|string
{
    return $this->security?->isGranted('IS_AUTHENTICATED_FULLY') === true;
}
```

Return values:

- `true` allows the action.
- `false` denies the action.
- A `string` is passed to Symfony Security as a required role or attribute.

`CreateAction`, `EditAction`, `DeleteAction` and `ShowAction` also support `->requireRole()`. Both the voter decision and the configured action role must allow access.

Current data-action mapping:

| Workflow | Resource-level hook |
|---|---|
| Create | `LUMINE_ADMIN_CREATE` |
| Edit | `LUMINE_ADMIN_EDIT` |
| Delete | `LUMINE_ADMIN_DELETE` |
| Restore | `LUMINE_ADMIN_RESTORE` |
| Show | `LUMINE_ADMIN_VIEW` |
| List/sidebar | `LUMINE_ADMIN_LIST` |
| Export | `LUMINE_ADMIN_EXPORT` |
| Import | `LUMINE_ADMIN_IMPORT` |
| Global search visibility | `LUMINE_ADMIN_LIST` then `LUMINE_ADMIN_VIEW` per record |

Bulk actions and modal actions use their own configured `->requireRole()` when present. Row actions are links and rely on the target route.

### Record-Level Permissions

Override record hooks when authorization depends on the entity instance:

```php
public function canEditRecord(object $record): bool
{
    return $record instanceof User
        && !in_array('ROLE_SUPER_ADMIN', $record->getRoles(), true);
}
```

Available record hooks:

- `canShowRecord(object $record): bool`
- `canEditRecord(object $record): bool`
- `canDeleteRecord(object $record): bool`

These hooks run after the resource-level check and after the record is loaded. They affect list row controls and direct show, edit and delete routes.

## Custom Data Queries

### `findDataCollection()`

Override `findDataCollection()` to customize the list/export base query. For Doctrine ORM resources, return a `QueryBuilder`:

```php
use Doctrine\ORM\QueryBuilder;

public function findDataCollection(): QueryBuilder
{
    return $this->em->getRepository($this->getEntityClass())
        ->createQueryBuilder('e')
        ->andWhere('e.inStock = true');
}
```

The root entity alias may be any valid Doctrine alias. The bundle detects it via `QueryBuilder::getRootAliases()` and uses the detected alias when layering search, sorting, filters, soft-delete conditions, list counts and exports. The alias `e` is used above only for illustration; any alias works:

```php
public function findDataCollection(): QueryBuilder
{
    return $this->em->getRepository(Product::class)->createQueryBuilder('product');
}
```

If the returned `QueryBuilder` has no root alias, the bundle throws an explicit `\LogicException`.

The query should select the resource root entity. It may add joins, fixed conditions or custom ordering, but the bundle may override ordering when the user sorts a column or when the default identifier ordering is applied.

The list component and export currently assume a single Doctrine identifier field for counting, row IDs and default ordering.

**Non-Doctrine backends:** if you register a custom `DataProviderInterface` implementation the bundle calls `findCollection(DataQueryInterface $query)` on your provider instead of `findDataCollection()`. You do not need to override `findDataCollection()` in that case. See [Data Provider](public-api.md#data-provider) for the registration contract.

#### Custom Data Provider — DTO example

The demo application ships a `WeatherForecast` DTO resource without any Doctrine dependency. It fetches its forecasts from the live Open-Meteo API (`api.open-meteo.com/v1/forecast`, no API key) through a scoped HTTP client, caches the responses (`cache.app`, TTL 3600s) and falls back to a deterministic in-memory generator when the network is unavailable. It shows how to wire up a non-Doctrine data provider:

1. **DTO class** — a `readonly` PHP class (`WeatherForecast`) with typed constructor properties and `getId(): int`.
2. **DataProvider** — `WeatherDataProvider` implements `DataProviderInterface`. It fetches 10 cities in one Open-Meteo request and maps WMO weather codes to `WeatherCondition`, caching the result for 1h and falling back to a deterministic generator on any failure. When it receives a neutral `GenericDataQuery` targeting `WeatherForecast`, it executes it in memory over those records: filtering through `InMemoryCriteriaEvaluator::matches()`, then sorting via the shared `InMemoryCriteriaEvaluator::sort()` and paginating from the query's recorded sorts and page. Every other query delegates to `DoctrineOrmDataProvider`.
3. **Resource** — `WeatherResource` extends `AbstractResource` with no query override. Because `WeatherForecast` is not a Doctrine-mapped class, the bundle routes the list, export, global search and autocomplete through a neutral `GenericDataQuery` automatically — even when `doctrine/orm` is installed (per-resource routing via `ClassMetadataFactory::isTransient()`).
4. **Services** — `config/services.yaml` replaces the default alias: `DataProviderInterface: alias: App\Weather\WeatherDataProvider`.

This pattern keeps the Weather domain completely free of Doctrine imports while reusing the full admin UI (list, filters, show, create, edit, delete).

### `findDataItem()`

Override `findDataItem()` to customize single-record lookup:

```php
public function findDataItem(int|string $id): ?object
{
    $product = $this->em->getRepository($this->getEntityClass())->find($id);

    return $product instanceof Product && $product->isInStock() ? $product : null;
}
```

This hook is used by show, edit, delete, restore and modal action routes.

Generated record, relation and modal routes accept any non-slash identifier segment. `findDataItem()` receives that route value as `int|string`, so resources using UUIDs or other string identifiers can resolve records by overriding this hook when Doctrine's default `find()` behavior is not enough.

## Soft Delete

If the entity implements `SoftDeletableInterface`, or has a `deletedAt` property typed `?\DateTimeImmutable` or `?\DateTimeInterface`, the resource is treated as soft-deletable. A `deletedAt` property with any other type (e.g. `string`, `int`, `bool`) is ignored.

Soft-deletable resources:

- exclude deleted records from list, export and global search unless list criteria request deleted records;
- soft-delete records by setting `deletedAt`;
- expose restore behavior through the generated restore route when delete is configured;
- can override `softDelete()`, `restore()` or the detection methods only if the default convention is not enough.

Prefer implementing `SoftDeletableInterface` for a stable public contract. The `deletedAt` property convention is supported as a fallback; when using it, the property **must** be typed `?\DateTimeImmutable` or `?\DateTimeInterface`.
