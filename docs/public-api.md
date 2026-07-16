# Public API and Backward Compatibility Policy

This page defines which LumineAdminBundle extension points are covered by the public backward compatibility promise.

The policy applies to the next stabilized public release. Until then, unclassified classes must be treated as internal implementation details.

## Stability levels

| Level | Meaning |
|---|---|
| Stable extension point | Applications may use, extend, or override it. Public and protected methods documented in this page are covered by backward compatibility. |
| Stable value object or builder | Applications may instantiate and configure it through documented factories and fluent methods. The class itself is public, but subclassing is not supported unless explicitly stated. |
| Customization surface | Applications may rely on the documented name or block for integration, but markup, CSS classes, JavaScript internals, and private template includes may change. |
| Internal | Not covered by backward compatibility. These classes, services, methods, templates, and controllers may change between minor releases. |

Backward compatibility covers signatures, return types, documented semantics, route names, configuration keys, and documented Twig blocks. It does not cover private properties, private services, generated HTML structure, CSS utility classes, or undocumented constructor details.

## Stable extension points

### Resources

`Sensiolabs\LumineAdminBundle\Resource\AbstractResource` is the primary stable extension point. Application resources should extend it and be registered as autowired/autoconfigured services.

Stable methods to implement or override:

- `getEntityClass(): string`
- `configureFields(): FieldCollection`
- `configureInfolist(): ?Infolist`
- `configureActions(): ActionCollection`
- `configureFilters(): FilterCollection`
- `configureListWidgets(): array`
- `configureBulkActions(): BulkActionCollection`
- `configureRowActions(): RowActionCollection`
- `configureModalActions(): ModalActionCollection`
- `configureRelationManagers(): array`
- `findDataCollection(): QueryBuilder`
- `findDataItem(int|string $id): ?object`
- `getEntityIdentifier(object $entity): string|int`
- `canCreate(): bool|string`
- `getEntityLabel(object $entity): string`
- `canEdit(): bool|string`
- `canDelete(): bool|string`
- `canShow(): bool|string`
- `canEditRecord(object $record): bool`
- `canDeleteRecord(object $record): bool`
- `canShowRecord(object $record): bool`
- `isGloballySearchable(): bool`
- `configureGlobalSearchFields(): array`
- `getPerPage(): int`

Authorization extension points are also public API:

- `Security\AdminPermission`
- `Security\AdminAuthorizationSubject`

Applications may register Symfony voters for these attributes and subjects. The bundle's fallback voter has priority `-255`, leaving higher-priority application voters in control when the access decision strategy is `priority`.

`findDataCollection()` may return a `QueryBuilder` using any valid Doctrine root alias. The bundle wraps the returned `QueryBuilder` in a `DoctrineDataQuery` and delegates collection and count operations to `DoctrineOrmDataProvider`. The returned `QueryBuilder` must define a root entity; if no root alias is available the bundle throws an explicit `\LogicException`.

Applications that use a persistence layer other than Doctrine ORM should register a custom `DataProviderInterface` implementation rather than overriding `findDataCollection()`. See the [Data Provider](#data-provider) section below.

Generated record routes accept any non-slash identifier segment. `findDataItem()` accepts `int|string`, so resources may resolve numeric IDs, UUIDs, slugs or other string identifiers as long as the value does not contain `/`. Generated record links use `getEntityIdentifier()` so resources whose Doctrine primary key is not named `id`, or whose public admin identifier is a slug, should override it.

`AsAdminResource` is a stable attribute for declaring label, slug, icon, order, and per-page metadata.

`Resource\ResourceListState` is a stable immutable value object passed to resource list `StatsCard` callbacks. Its getters expose the current search, filters, soft-delete visibility and active tab; `toCriteria()` returns the subset accepted by `buildFilteredQueryBuilder()`.

### Fields

The field classes in `Sensiolabs\LumineAdminBundle\Field` are stable value objects/builders:

- `TextField`, `EmailField`, `TextareaField`, `UrlField`, `TelephoneField`
- `NumberField`, `MoneyField`, `RangeField`, `PercentField`
- `BooleanField`, `ChoiceField`, `EnumField`
- `DateTimeField`
- `RelationField`, `OneToManyField`, `CollectionField`
- `FileField`, `ImageField`
- `RichTextField`, `ColorField`, `PasswordField`, `TagsField`, `SlugField`, `KeyValueField`
- `HiddenField`, `IdField`
- layout objects: `Section`, `Tabs`, `Tab`, `Wizard`, `Step`
- collections/interfaces used by resources: `FieldCollection`, `FieldInterface`, `FieldOrSectionInterface`, `ToggleableFieldInterface`, `GroupableFieldInterface`
- table grouping: `Table\TableGroup`, `Table\TableGroupCollection`

Applications may use the documented `make()` factory and fluent configuration methods, including `toggleable()` for opt-in index column visibility preferences and `groupable()` for table grouping. `new()` is deprecated in favour of `make()`; both work during the transition but `new()` emits an `E_USER_DEPRECATED` notice. Subclassing concrete field classes is not supported because the base constructor is final. New field types should implement `FieldInterface` or extend `AbstractField` only when they can follow the existing field contract.

`NumberField::summarize()` and `MoneyField::summarize()` are stable fluent APIs. They accept a lowercase operation name or the stable `Table\TableSummary` value object. `TableSummary::sum()`, `avg()`, `min()`, `max()` and `count()` configure the aggregate rendered for the current page and complete filtered query.

Field visibility and read-only callbacks are UI behavior. They must not be treated as a security boundary.

### Infolists

The following classes are stable builders for dedicated resource detail pages:

- `Infolist\Infolist`
- `Infolist\Section`
- entries: `TextEntry`, `BadgeEntry`, `IconEntry`, `ImageEntry`, `MediaEntry`, `RichTextEntry`, `KeyValueEntry`, `RepeatableEntry`, `TableEntry`
- collection/item contracts: `InfolistItemInterface`, `EntryInterface`, `AbstractEntry`

Applications may use the documented `Infolist::make()`, `Section::make()` and entry `make()` factories with their fluent configuration methods. `new()` is deprecated in favour of `make()` and emits an `E_USER_DEPRECATED` notice. Concrete built-in entries are stable value objects/builders; subclassing them is not supported unless explicitly documented. A custom `EntryInterface` implementation uses the plain-text fallback renderer; custom markup renderers are not currently a public extension point.

`AbstractResource::configureInfolist()` returning `null` preserves the field-based detail page. Returning an `Infolist` opts that resource into the dedicated entry renderer. Entry visibility and formatting are presentation behavior and are not an authorization boundary.

### Filters

The filter classes in `Sensiolabs\LumineAdminBundle\Filter` are stable value objects/builders:

- `TextFilter`
- `BooleanFilter`
- `DateRangeFilter`
- `NumberRangeFilter`
- `EntityFilter`
- `SelectFilter`
- `QueryBuilderFilter`
- `FilterCollection`
- `FilterInterface`

Applications may use `make()`, `setLabel()`, `setAlias()`, and `withField()` as documented. `new()` is deprecated in favour of `make()` and emits an `E_USER_DEPRECATED` notice. The default filter alias is `e`; when a filter keeps that default the bundle automatically rewrites it to the resource's detected root alias before applying it. Calling `setAlias()` explicitly overrides this rewrite and the provided alias is used as-is. Custom filters may implement `FilterInterface` or extend `AbstractFilter`.

`FilterInterface::apply(DataQueryInterface $query, mixed $value): void` is a stable public contract. Custom filter implementations receive an ORM-agnostic `DataQueryInterface` rather than a Doctrine `QueryBuilder` directly, allowing the same filter class to be reused across different data providers. The bundle's built-in filters build neutral criteria expressions (see the [Criteria model](#criteria-model) below) and call `DataQueryInterface::where()`; they no longer assume a Doctrine implementation.

`QueryBuilderFilter` additionally exposes the documented `addTextField()`, `addBooleanField()`, `addNumberField()`, `addDateField()` and `addRelationField()` configuration methods. Its field/operator whitelist, parameterized-value behavior and flat `AND`/`OR` semantics are part of the public contract. Its internal rule rendering and LiveComponent orchestration remain internal.

### Actions

The action classes in `Sensiolabs\LumineAdminBundle\Action` are stable value objects/builders:

- CRUD actions: `CreateAction`, `ShowAction`, `EditAction`, `DeleteAction`
- data actions: `ExportAction`, `ImportAction`
- custom actions: `RowAction`, `BulkAction`, `BulkDeleteAction`, `ModalAction`, `ActionGroup`
- collections/interfaces: `ActionCollection`, `RowActionCollection`, `BulkActionCollection`, `ModalActionCollection`, `ActionGroupCollection`, `ActionInterface`, `BulkActionInterface`, `ConditionalActionInterface`, `LifecycleActionInterface`
- business interruption: `ActionInterruptedException`

Applications may use the documented `make()` factory and fluent configuration methods. Subclassing concrete action classes is not supported because the base constructor is final. Custom actions should use the dedicated custom action classes or implement the relevant interface.

Action roles configured with `requireRole()` are stable. The exact controller orchestration remains internal.

`BulkAction` and `ModalAction` expose stable `validateUsing()`, `before()` and `after()` builders. Validators return `null` to continue or a string/`TranslatableInterface` to interrupt. Their validation, hooks, handler and final flush are atomic on the Doctrine connection used by the bundle. `ActionInterruptedException` is the stable explicit interruption mechanism for hooks. These APIs are intentionally not added to `ActionInterface` or `BulkActionInterface`, preserving existing custom implementations.

`LifecycleActionInterface` describes the fluent configuration contract; it does not make a third-party action executable by itself. Implementations remain responsible for invoking their configured lifecycle around `execute()`, while the bundle controller supplies the transaction boundary to bulk action implementations.

### Dashboards and widgets

`Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard` is a stable extension point. Applications may implement:

- `configureWidgets(): array`
- `configureNavigation(): array`
- `configureFilters(): array`

The following widget classes and interfaces are stable builders:

- `StatsCard`
- `PieChart`
- `LineChart`
- `BarChart`
- `AbstractTableWidget`
- `WidgetInterface`
- `ResolvableWidgetInterface`
- `ChartWidgetInterface`

The dashboard filter builders are also stable:

- `DashboardFilter`
- `DashboardFilters`

Dashboard services are discovered through autoconfiguration. Widget classes implementing `WidgetInterface` are also autoconfigured with the `lumine_admin.widget` tag and can be returned as class-strings from `configureWidgets()` for full DI resolution.

Widget closures may receive the active `DashboardFilters` instance as an optional second argument when the dashboard defines filters.

Widget and filter factories now use `make()` as the canonical name. `StatsCard::make()`, `PieChart::make()`, `LineChart::make()`, `BarChart::make()` and `DashboardFilter::make()` are deprecated in favour of their `make()` equivalents and emit an `E_USER_DEPRECATED` notice.

`StatsCard` instances returned by `AbstractResource::configureListWidgets()` instead receive `ResourceListState` through their value closure. `StatsCard::resolveResourceCallable()` is public orchestration used by the list component; applications normally configure the closure through `withValue()` rather than calling the resolver.

`AbstractChartWidget` is an internal base class shared by the built-in chart widgets. Applications should keep using `PieChart`, `LineChart`, `BarChart` or `ChartWidgetInterface` instead of extending it directly.

### Navigation

The following navigation classes are stable value objects/builders:

- `NavigationGroup`
- `NavigationLink`
- `NavigationSeparator`
- `NavigationItemInterface`

Applications may return them from `AbstractDashboard::configureNavigation()`. Resource badge configuration through the protected `setBadge()` and `setBadgeColor()` methods on `AbstractResource` is stable for resource subclasses.

### Relation managers

`Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager` is a stable extension point for related-record CRUD on resource detail pages.

Stable methods to implement or override:

- `configureFields(): FieldCollection`
- `configureActions(): ActionCollection`
- `initializeNewEntity(object $entity, object $parentEntity, ?UserInterface $user): void`
- `getRelationship(): string`
- `getLabel(): string`
- `getRelatedEntityClass(ResourceMetadataInterface $metadata): string`

Generated relation routes accept non-slash parent and related identifier segments.

### Soft delete

`SoftDeletableInterface` is a stable optional integration point. Entities implementing it are treated as soft-deletable by the bundle.

The fallback convention that detects a `deletedAt` property is supported, but `SoftDeletableInterface` is the preferred public contract.

### Custom admin pages

`AsAdminPage`, `AbstractAdminPage` and their metadata/context methods are stable application extension points. Page routes are GET-only static paths. Their generated route names use `admin_page_<normalized_path>`; changing a declared page path therefore changes both its URL and route name.

See [Custom Admin Pages](pages.md) for the complete declaration, template and security contract.

## Data Provider

The data provider layer decouples the admin bundle from any specific persistence mechanism. Three interfaces form the stable extension surface:

### `DataProviderInterface`

`Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface` is the primary extension point for replacing or augmenting data access. It defines:

- `findCollection(DataQueryInterface $query): iterable` — returns records matching the query, respecting pagination set via `setPage()`.
- `countCollection(DataQueryInterface $query): int` — total count ignoring pagination, used for paginator rendering.
- `findOne(string $resourceClass, mixed $id): ?object` — single-record lookup by identifier.
- `persist(object $record): void` — stages a record for insertion or update.
- `remove(object $record): void` — stages a record for deletion.
- `flush(): void` — commits pending writes to the underlying storage.
- `getResourceMetadata(string $resourceClass): ResourceMetadataInterface` — returns schema introspection (field names, identifiers, associations) so ORM-agnostic consumers (list search, global search, relation autocomplete) can validate user-supplied field names without Doctrine's `ClassMetadata`.

`DoctrineOrmDataProvider` is the default implementation and is only registered when `doctrine/orm` is present in the project. When `doctrine/orm` is absent the bundle expects an application-provided implementation. Import handlers (configured via `ImportAction::withHandler()`) receive the provider as their second argument — `fn(array $row, DataProviderInterface $provider)` — and persist through it rather than through an `EntityManagerInterface`.

#### Booting without `doctrine/orm`

The container compiles and boots without `doctrine/orm` installed. The core services (`AdminController`, `ResourceListComponent`, `InlineCreateController`, `NavigationResolver`) treat `EntityManagerInterface` as an optional dependency; the Doctrine-specific services are registered only when `doctrine/orm` is present. What this means in practice:

- **ORM-agnostic (work through `DataProviderInterface`):** create, edit and delete (persist/remove/flush), the show/detail page (`findOne`), the navigation sidebar, the **list** page (search, sort, filters and pagination through a neutral `GenericDataQuery` the provider executes), CSV/XLSX **export** and CSV **import**, the **global-search** field, and **relation autocomplete**. Search and autocomplete validate user-supplied field names through `ResourceMetadataInterface` (`getFieldNames()`/`isAssociation()`) before use.
- **Requires `doctrine/orm` (degrades gracefully when absent):**
  - Replicate, relation managers, and dashboard/table widgets aggregate through Doctrine metadata/queries; they respond `501` or render unresolved rather than fatally.
  - The list's summary row and per-tab badge counts (`getSummaries()`/`getTabBadgeCounts()`) are Doctrine SQL aggregates and render empty without `doctrine/orm` (the list rows themselves are agnostic).
  - On the agnostic list/export path, table tabs (a Doctrine `QueryBuilder` callback) and relation (dotted-field) filters/sorts require a Doctrine join and are unsupported; simple scalar criteria work.

The neutral path is not only for EM-less applications: a resource whose entity class is **not Doctrine-mapped** (a DTO) is routed through `GenericDataQuery` even when `doctrine/orm` is installed. The routing is decided per resource via `ClassMetadataFactory::isTransient()` — mapped entities keep the Doctrine path unchanged, transient classes get the agnostic path (with the same graceful degradations as above: adjacent-record navigation, summary row and tab badges are disabled for them).

#### `InMemoryCriteriaEvaluator`

`Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator` executes a `GenericDataQuery` criteria tree against plain PHP objects, so a custom provider (in-memory, remote API, file-based) never has to re-translate the criteria model:

- `matches(GenericDataQuery $query, object $record): bool` — evaluates the query's recorded expressions against one record. Simple comparisons and `AND`/`OR` composites are supported; association and collection criteria throw a `\LogicException` (they require a join semantics no in-memory evaluation can honour). Backed-enum record values are compared by their backing value.
- `propertyName(string $field, string $alias): string` — strips the query alias from a criteria field path (`e.city` → `city`) to resolve the record property.

The demo `WeatherDataProvider` is the reference consumer: it filters with `matches()`, then applies the query's sorts and pagination itself.

To register a custom data provider, implement the interface and declare the service in `config/services.yaml`, explicitly aliasing `DataProviderInterface` to your implementation:

```php
namespace App\Admin;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

final class MyDataProvider implements DataProviderInterface
{
    public function findCollection(DataQueryInterface $query): iterable
    {
        // return records for $query->getResourceClass()
    }

    public function countCollection(DataQueryInterface $query): int
    {
        // return total count
    }

    public function findOne(string $resourceClass, mixed $id): ?object
    {
        // return record or null
    }

    public function persist(object $record): void {}

    public function remove(object $record): void {}

    public function flush(): void {}
}
```

```yaml
# config/services.yaml
services:
    App\Admin\MyDataProvider:
        autowire: true

    Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface:
        alias: App\Admin\MyDataProvider
        public: true
```

The bundle's `DataProviderPass` compiler pass verifies that an alias or definition for `DataProviderInterface` exists at container compile time and throws a `\LogicException` if none is found.

### `DataQueryInterface`

`Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface` is the stable ORM-agnostic query descriptor passed to `DataProviderInterface` methods. It exposes:

- `getResourceClass(): string` — the FQCN being queried.
- `where(Expression $expression): static` — adds a neutral criteria expression (see the [Criteria model](#criteria-model) below); the implementation translates it to its storage layer.
- `addCriteria(string $field, string $operator, mixed $value): static` — adds a simple filter criterion (immutable builder). Retained for backward compatibility; `where()` is the richer, preferred entry point.
- `addSort(string $field, string $direction): static` — adds an ordering directive (immutable builder).
- `setPage(int $page, int $itemsPerPage): static` — configures pagination (immutable builder).
- `getPage(): int` — current 1-based page.
- `getItemsPerPage(): int` — maximum items per page.

`DoctrineDataQuery` is the concrete Doctrine ORM implementation. It wraps a `QueryBuilder` and is only available when `doctrine/orm` is present. Its `where()` translates the criteria tree into DQL, binding every value as a parameter and resolving operators from the `Operator` enum (never from request data), keeping operator injection structurally impossible.

#### Criteria model

`Sensiolabs\LumineAdminBundle\DataProvider\Criteria` is the stable, ORM-agnostic extension point for expressing filter criteria. It is composed of pure value objects and enums:

- `Expression` — marker interface implemented by all criteria nodes.
- `Comparison` — a single field comparison: `field`, `Operator`, `value`, `association` (wrap the field in an association reference such as Doctrine `IDENTITY(...)`), and a `ValueType` binding hint.
- `CompositeExpression` — a group of expressions joined by a single `Combinator` (`And`/`Or`), translated as one parenthesized group.
- `CollectionComparison` — a comparison over a to-many association (`association`, `property`, `Operator`, `value`); a Doctrine provider joins the association and marks the query distinct.
- `Operator` — the closed set of comparison operators (`Equal`, `NotEqual`, `GreaterThan`, `GreaterThanOrEqual`, `LessThan`, `LessThanOrEqual`, `Contains`, `NotContains`, `StartsWith`, `EndsWith`, `In`, `NotIn`, `Between`, `IsNull`, `IsNotNull`).
- `Combinator` — `And` / `Or`.
- `ValueType` — `Auto` or `Decimal` (the latter tells a Doctrine provider to bind the string value as DECIMAL, preserving numeric precision on comparisons/boundaries).

Association criteria (`Comparison::$association === true`) and `CollectionComparison` require a provider capable of resolving associations and joins (the Doctrine provider); a purely in-memory provider may reject them.

### `ResourceMetadataInterface`

`Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface` abstracts mapping metadata so the bundle can inspect fields, identifiers and associations without depending on Doctrine `ClassMetadata`. It defines:

- `getFieldNames(): array` — names of all scalar/embedded fields.
- `getIdentifierFieldNames(): array` — names of identifier fields (primary key).
- `getAssociationTargetClass(string $field): string` — target FQCN for an association field.
- `isAssociation(string $field): bool` — whether a field is a mapped association.
- `isNullable(string $field): bool` — whether a scalar field accepts null.

`DoctrineResourceMetadata` is the Doctrine ORM implementation. Custom data providers that need metadata introspection should provide their own `ResourceMetadataInterface` implementation.

## Routes

Route names generated by the bundle are stable public API:

| Name | Stability notes |
|---|---|
| `admin_dashboard` | Stable name. Path follows `lumine_admin.route_prefix`. |
| `admin_page_<normalized_path>` | Generated for each custom page. GET-only; name and path follow the page declaration. |
| `admin_locale_switch` | Stable name. Persists the selected admin locale in the user session, POST. |
| `admin_resource_list` | Stable name. |
| `admin_resource_new` | Stable name. |
| `admin_resource_export` | Stable name. |
| `admin_resource_import` | Stable name. |
| `admin_resource_show` | Stable name. Non-slash `id` requirement. |
| `admin_resource_edit` | Stable name. Non-slash `id` requirement. |
| `admin_resource_delete` | Stable name. Non-slash `id` requirement, POST. |
| `admin_resource_restore` | Stable name. Non-slash `id` requirement, POST. |
| `admin_resource_bulk` | Stable name, POST. |
| `admin_relation_new` | Stable name. Non-slash parent `id` requirement. |
| `admin_relation_edit` | Stable name. Non-slash `id` and `relId` requirements. |
| `admin_relation_delete` | Stable name. Non-slash `id` and `relId` requirements, POST. |
| `admin_modal_action_form` | Stable name. Non-slash `id` requirement, GET. |
| `admin_modal_action_submit` | Stable name. Non-slash `id` requirement, POST. |

Route paths may change only with a documented backward compatibility plan. Route requirements, supported HTTP methods, and parameter names are part of the public contract once documented.

## Templates and Twig blocks

The following Twig blocks in `@LumineAdmin/layout.html.twig` are stable customization surfaces:

- `title`
- `stylesheets`
- `breadcrumb`
- `content`

Applications may override the top-level page templates if needed:

- `@LumineAdmin/layout.html.twig`
- `@LumineAdmin/dashboard.html.twig`
- `@LumineAdmin/resource/list.html.twig`
- `@LumineAdmin/resource/new.html.twig`
- `@LumineAdmin/resource/edit.html.twig`
- `@LumineAdmin/resource/show.html.twig`
- `@LumineAdmin/resource/import.html.twig`
- `@LumineAdmin/relation/form.html.twig`

Component and partial templates under `@LumineAdmin/components/**`, widget templates, and the bundled form theme are customization surfaces, not full BC contracts. They may be overridden by applications, but their internal markup, CSS classes, includes, data attributes, and local variable names may change between minor releases.

The LiveComponent root templates for `Admin:ResourceList` and `Admin:GlobalSearch` will keep rendering `{{ attributes }}` on their root element.

## Internal classes and services

The following classes are internal implementation details unless another section explicitly lists them as public:

- controllers in `Sensiolabs\LumineAdminBundle\Controller`
- registries in `Sensiolabs\LumineAdminBundle\Registry` and `Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry`
- LiveComponent classes in `Sensiolabs\LumineAdminBundle\Component`
- route loader implementation in `Sensiolabs\LumineAdminBundle\Routing`
- form types in `Sensiolabs\LumineAdminBundle\Form\Type`
- Twig extension classes in `Sensiolabs\LumineAdminBundle\Twig`
- maker internals in `Sensiolabs\LumineAdminBundle\Maker`
- service IDs, tags, and container parameters not documented in `docs/configuration.md`
- Stimulus controller internals under `assets/controllers`

The bundle class `LumineAdminBundle` is public only as the Symfony bundle entry point. Its internal configuration loading, prepend wiring, service imports, and private parameters are not application extension points.

## Public and protected method policy

For classes marked as stable extension points, documented public and protected methods are covered by backward compatibility. The bundle may add new optional methods or arguments only when PHP compatibility allows existing subclasses and callers to continue working.

For classes marked as stable builders/value objects, documented public methods are covered by backward compatibility. Protected methods are not an extension contract unless this page explicitly says so.

For internal classes, public methods are public for framework integration or testing convenience only. They are not covered by backward compatibility.

## Breaking changes and deprecations

A backward compatibility break includes:

- removing or renaming a stable class, interface, route name, configuration key, Twig block, or documented method;
- narrowing accepted argument types or widening required return types on stable APIs;
- changing documented semantics of permissions, filters, route parameters, or resource hooks;
- removing a documented template customization surface without replacement.

Backward compatibility breaks must be called out in the changelog and release notes. When practical, the bundle should provide a deprecation period before removal.
