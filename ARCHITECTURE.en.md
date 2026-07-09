# LumineAdminBundle — Technical Architecture

> Quick onboarding reference for new contributors.
> Stack: PHP 8.3+, Symfony 7.x, Doctrine ORM 3.x, Symfony UX (LiveComponent, Stimulus, Turbo), Tailwind CSS v4.

---

## Overview

LumineAdminBundle is a Symfony bundle that auto-generates a CRUD administration interface from annotated PHP classes. The approach is declarative: developers define **Resources**, and the bundle generates routes, forms, lists and views automatically.

```
App (consuming project)
│
├── src/Admin/ProductResource.php   ← Resource annotated with #[AsAdminResource]
│         extends AbstractResource
│
└── config/packages/lumine_admin.yaml

Bundle (sensiolabs/lumine-admin-bundle)
│
├── LumineAdminBundle.php           ← DI entry point + configuration
├── src/Routing/AdminRouteLoader.php ← dynamically generates all routes
├── src/Controller/AdminController.php ← single controller, all actions
├── src/Component/ResourceListComponent.php ← LiveComponent list + filters
└── templates/                      ← Twig + Tailwind CSS
```

---

## `src/` Directory Structure

```
src/
├── LumineAdminBundle.php          # Bundle entry point: DI, config, autoconfiguration
│
├── Attribute/                     # PHP 8 Attributes for autodiscovery
│   ├── AsAdminResource.php        # Decorates a Resource: label, slug, icon, order, perPage
│   ├── AsAdminPage.php            # Decorates a custom Page: template, routeName
│   └── AsDashboard.php            # Decorates a Dashboard: slug, order, role
│
├── Resource/                      # Core: entity → admin section mapping
│   ├── AbstractResource.php       # Base class to extend (all configure* methods)
│   └── ResourceListState.php      # LiveComponent DTO: page, sort, filters, tab, q, showDeleted
│
├── Registry/                      # Extension catalogs
│   ├── ResourceRegistryInterface.php
│   └── ResourceRegistry.php       # Tagged iterator lumine_admin.resource → slug → Resource map
│
├── Routing/
│   └── AdminRouteLoader.php       # Generates admin_resource_list, _new, _edit, _show, _delete…
│
├── Controller/
│   ├── AdminController.php        # 1 controller: dashboard, list, new, edit, show, delete,
│   │                              #   restore, replicate, export, import, bulk*, relation*, modal*
│   ├── AutocompleteController.php # JSON endpoint for RelationField (search-as-you-type)
│   ├── InlineCreateController.php # Turbo Frame endpoint for inline creation in a RelationField
│   ├── LocaleController.php       # Locale switching via cookie
│   ├── NotificationController.php # JSON endpoint for notifications (mark as read)
│   └── ReactiveFormController.php # Endpoint for reactive form partial reloads
│
├── Dashboard/
│   ├── AbstractDashboard.php      # Tag lumine_admin.dashboard: configureWidgets(), configureFilters()
│   ├── DashboardRegistry.php      # Resolves the active dashboard (slug or first registered)
│   ├── Filter/
│   │   ├── DashboardFilter.php    # Dashboard filter definition (label, type, options)
│   │   └── DashboardFilters.php   # Collection + hydration from query string
│   └── Widget/
│       ├── WidgetInterface.php
│       ├── StatsCard.php          # Metric card with a callable or static value
│       ├── AbstractChartWidget.php
│       ├── BarChart.php / LineChart.php / PieChart.php  # Chart.js wrappers
│       ├── ChartWidgetInterface.php
│       └── AbstractTableWidget.php # Paginated table widget in the dashboard
│
├── Page/
│   ├── AbstractAdminPage.php      # Tag lumine_admin.page: getTemplate(), getRole(), getContext()
│   └── AdminPageRegistry.php      # Resolves a page by routeName
│
├── Field/                         # Form / list / detail fields
│   ├── FieldInterface.php         # getName(), getLabel(), getFormType(), getFormOptions()…
│   ├── AbstractField.php          # Base implementation (fluent, readOnly, hidden…)
│   ├── FieldCollection.php        # Container + helpers getListFields(), getFormFields(), getDetailFields()
│   ├── FieldOrSectionInterface.php # Union: Field | Section | Tab | Wizard | Step
│   ├── GroupableFieldInterface.php # groupBy capability (TextField, DateField, EnumField)
│   ├── GroupableFieldTrait.php
│   ├── CopyableFieldInterface.php / CopyableFieldTrait.php
│   ├── StackedColumnInterface.php / StackedColumn.php / StackedColumnTrait.php
│   ├── SummarizableFieldTrait.php # summarize(TableSummary) → table footer aggregate
│   ├── ReactiveFieldTrait.php     # Reactive field (reload on change)
│   ├── ToggleableFieldInterface.php # Column can be toggled by the user
│   │
│   ├── # --- Scalar fields ---
│   ├── TextField.php
│   ├── TextareaField.php
│   ├── EmailField.php
│   ├── NumberField.php
│   ├── MoneyField.php
│   ├── BooleanField.php
│   ├── DateField.php
│   ├── DateTimeField.php
│   ├── TimeField.php
│   ├── ColorField.php
│   ├── RangeField.php
│   ├── PasswordField.php
│   ├── SlugField.php
│   ├── EnumField.php
│   ├── ChoiceField.php
│   ├── TagsField.php
│   ├── RichTextField.php
│   ├── KeyValueField.php
│   │
│   ├── # --- File fields ---
│   ├── FileField.php
│   ├── ImageField.php
│   ├── MediaField.php
│   │
│   ├── # --- Relation fields ---
│   ├── RelationField.php          # ManyToOne / autocomplete + inline create
│   ├── OneToManyField.php         # Embedded collection
│   ├── CollectionField.php        # Generic symfony/form CollectionType
│   ├── RepeaterField.php          # Typed block repeater
│   │
│   ├── # --- Form layout ---
│   ├── Section.php                # Field group with a title (columns)
│   ├── Tab.php / Tabs.php         # Tabbed form
│   ├── Wizard.php / Step.php      # Multi-step form wizard
│   ├── Callout.php                # Static informational block
│   ├── LayoutTag.php              # Internal tag (Section/Tab/Wizard discriminant)
│   ├── BuilderField.php           # Content block editor (page builder)
│   ├── BuilderBlockDefinition.php
│   └── FormSectionBuilder.php     # Service: FieldCollection → sections for Twig
│
├── Filter/                        # List filters
│   ├── FilterInterface.php        # applyTo(QueryBuilder, value): void
│   ├── AbstractFilter.php         # Base: label, field, alias, withAlias() clone-pattern
│   ├── FilterCollection.php
│   ├── FilterLayout.php           # Layout (horizontal / vertical)
│   ├── TextFilter.php
│   ├── BooleanFilter.php
│   ├── DateRangeFilter.php
│   ├── NumberRangeFilter.php
│   ├── EntityFilter.php
│   ├── SelectFilter.php
│   ├── TernaryFilter.php
│   └── QueryBuilderFilter.php     # AND/OR filters with a field whitelist
│
├── Action/                        # Actions configured on a Resource
│   ├── ActionInterface.php        # getName(), getLabel(), getRequiredRole()…
│   ├── AbstractAction.php
│   ├── ActionCollection.php       # has(name), get(name), all()
│   ├── ActionGroupCollection.php  # Action groups in the toolbar
│   ├── ActionGroup.php
│   ├── ActionPlacement.php        # Enum: toolbar | row
│   │
│   ├── # --- Standard CRUD actions ---
│   ├── CreateAction.php
│   ├── EditAction.php
│   ├── ShowAction.php
│   ├── DeleteAction.php
│   ├── ForceDeleteAction.php
│   ├── ExportAction.php           # withFormats(['csv','xlsx'])
│   ├── ImportAction.php           # withColumns([…]) + withHandler(callable)
│   ├── ReplicateAction.php        # PHP clone + reset ID + inverse associations
│   │
│   ├── # --- Special actions ---
│   ├── LinkAction.php             # Link to an external URL or named route
│   ├── ModalAction.php            # Form inside a Turbo Frame modal
│   ├── ModalSecondaryAction.php   # Secondary action inside a modal
│   ├── ModalActionCollection.php
│   ├── BulkAction.php             # Action on a multi-row selection
│   ├── BulkDeleteAction.php
│   ├── BulkForceDeleteAction.php
│   ├── BulkActionCollection.php
│   ├── RowAction.php              # Per-row link (route + params callable)
│   ├── RowActionCollection.php
│   │
│   ├── # --- Capability interfaces ---
│   ├── BadgeCapableInterface.php / BadgeCapableTrait.php   # Numeric badge on action
│   ├── ConditionalActionInterface.php / ConditionalActionTrait.php  # isVisible / isDisabled
│   ├── ShortcutCapableInterface.php / ShortcutCapableTrait.php
│   ├── TooltipActionInterface.php / TooltipActionTrait.php
│   ├── ColorableActionInterface.php
│   ├── ExternalUrlActionInterface.php
│   ├── LabelableActionInterface.php
│   ├── PlaceableActionInterface.php
│   ├── LifecycleActionInterface.php / LifecycleActionTrait.php  # before/after/validateUsing
│   └── ActionInterruptedException.php  # Cleanly interrupt an action with a user message
│
├── Infolist/                      # Read-only detail view (alternative to configureFields for show)
│   ├── InfolistItemInterface.php
│   ├── EntryInterface.php
│   ├── AbstractEntry.php
│   ├── Infolist.php               # Section container
│   ├── InfolistRenderer.php       # Service: Infolist + entity → Twig sections
│   ├── Section.php
│   ├── TextEntry.php
│   ├── BadgeEntry.php
│   ├── IconEntry.php
│   ├── ImageEntry.php
│   ├── MediaEntry.php
│   ├── RichTextEntry.php
│   ├── KeyValueEntry.php
│   ├── TableEntry.php
│   ├── RepeatableEntry.php
│   ├── ColorPalette.php           # Value → CSS color mapping for BadgeEntry
│   └── SafeUrl.php                # Validated URL wrapper (prevents javascript:)
│
├── Relation/
│   └── AbstractRelationManager.php  # Base for related-record CRUD on a show/edit page
│                                    # Properties: $relationship, getLabel()
│                                    # Methods: configureFields(), configureActions()
│
├── Navigation/
│   ├── NavigationItemInterface.php
│   ├── NavigationGroup.php        # Sidebar group (label, icon)
│   ├── NavigationLink.php         # External link in the sidebar
│   ├── NavigationSeparator.php    # Visual divider in the sidebar
│   └── NavigationResolver.php     # Service: resources + custom nav → sidebar tree
│
├── Security/
│   ├── AdminPermission.php        # Enum: Create, Edit, Delete, View, List, Export, Import,
│   │                              #        Restore, ForceDelete, Replicate
│   ├── AdminAuthorizationSubject.php  # Voter subject: (resource, ?record)
│   └── Voter/
│       └── ResourcePermissionVoter.php  # Symfony voter: calls resource->canCreate() etc.
│                                        # priority -255 (fallback after application voters)
│
├── Service/
│   ├── ExportService.php          # streamCsv(), streamXlsx() from QueryBuilder + fields
│   └── ImportService.php          # processCsvImport(action, filepath) → per-line report
│
├── Notification/
│   ├── NotificationInterface.php
│   ├── Notification.php           # getMessage(), getType(), isRead()
│   ├── NotificationService.php    # add(), all(), markRead()
│   ├── NotificationStorageInterface.php
│   └── SessionNotificationStorage.php  # Session-based storage
│
├── Event/                         # CRUD events dispatched when lumine_admin.events.enabled
│   ├── BeforeCreate.php / AfterCreate.php
│   ├── BeforeUpdate.php / AfterUpdate.php
│   ├── BeforeDelete.php / AfterDelete.php
│   └── BeforeReplicate.php / AfterReplicate.php
│
├── EventSubscriber/
│   ├── AuditLogSubscriber.php     # Optional: persists CRUD mutations to the database
│   └── MercureResourceSubscriber.php  # Optional: publishes mutations via Mercure SSE
│
├── EventListener/
│   └── AdminLocaleListener.php    # kernel.request: applies admin locale from cookie
│
├── Component/
│   ├── ResourceListComponent.php  # LiveComponent: paginated list with sort, filters, search, groupBy
│   └── GlobalSearchComponent.php  # LiveComponent: cross-resource search
│
├── Table/
│   ├── TableGroup.php             # Row group (field, label override)
│   ├── TableGroupCollection.php   # make([TableGroup, …])
│   └── TableSummary.php           # Column aggregate: sum, avg, min, max, count
│
├── TableTab/
│   ├── TableTab.php               # List tab (pre-defined filter scope)
│   └── TableTabCollection.php
│
├── SoftDelete/
│   └── SoftDeletableInterface.php # softDelete(entity), restore(entity), isEntityDeleted(entity)
│
├── Doctrine/
│   └── LikePattern.php            # Escapes % and _ in LIKE values
│
├── DataCollector/
│   └── AdminDataCollector.php     # Symfony Profiler: loaded resources, queries
│
├── Maker/
│   └── MakeAdminResource.php      # make:admin:resource → generates a Resource skeleton class
│
└── Twig/
    ├── AdminExtension.php         # Twig functions/filters: lumine_*, instanceof test
    └── NotificationExtension.php  # Twig function: lumine_notifications()
```

---

## Key Concepts

### 1. Resource

The main extension point. Each Resource is a PHP service that:
- wraps a Doctrine entity
- declares the fields (list, form, detail)
- declares the available actions
- declares filters, tabs, groups, bulk actions, modal actions, relation managers

```
AbstractResource
 └── getEntityClass(): string                    [REQUIRED]
 └── configureFields(): FieldCollection          [REQUIRED]
 └── configureActions(): ActionCollection        [REQUIRED]
 └── configureFilters(): FilterCollection        [optional]
 └── configureInfolist(): ?Infolist              [optional, overrides show]
 └── configureTableTabs(): TableTabCollection    [optional]
 └── configureTableGroups(): TableGroupCollection [optional]
 └── configureListWidgets(): StatsCard[]         [optional]
 └── configureBulkActions(): BulkActionCollection [optional]
 └── configureRowActions(): RowActionCollection  [optional]
 └── configureModalActions(): ModalActionCollection [optional]
 └── configureRelationManagers(): string[]       [optional, FQCNs]
 └── configureNavigation(): NavigationGroup|... [optional]
 └── canCreate/Edit/Delete/Show(): bool|string   [resource-level permission]
 └── canEditRecord/canDeleteRecord(entity): bool [record-level permission]
 └── findDataCollection(em): QueryBuilder        [optional, base list query]
 └── findDataItem(em, id): ?object               [optional, single record lookup]
 └── getEntityIdentifier(entity): string|int     [optional, default getId()]
 └── getEntityLabel(entity): string              [optional, title on show/edit]
 └── configureFormOptions(operation): array      [optional, validation_groups…]
 └── getSlug(): string                           [resolved from AsAdminResource::slug or entityClass]
 └── getLabel(): string
 └── getIcon(): string
 └── isSoftDeletable(): bool                     [auto-detected via SoftDeletableInterface or deletedAt]
```

**Autoconfiguration**: every service tagged `lumine_admin.resource` (via `registerForAutoconfiguration`) is collected into `ResourceRegistry`.

### 2. Dashboard

```
AbstractDashboard
 └── configureWidgets(): WidgetInterface[]       [StatsCard, BarChart, LineChart, PieChart, TableWidget]
 └── configureFilters(): DashboardFilter[]       [shared filters across widgets]
 └── getSlug(): string
 └── getRequiredRole(): ?string
```

### 3. Custom Page

```
AbstractAdminPage
 └── getTemplate(): string                       [Twig path]
 └── getRole(): ?string
 └── getRouteName(): string
 └── getContext(): array                          [Twig variables]
```

### 4. Field

Each Field is an **immutable** (fluent) object describing how an entity property is:
- displayed in the list (`renderValue()`)
- displayed in the detail view (`renderDetailValue()`)
- edited in the form (`getFormType()`, `getFormOptions()`)

```
AbstractField
 └── getName(): string
 └── getLabel(): string
 └── getFormType(): string                       [Symfony FormType FQCN]
 └── getFormOptions(): array
 └── isShownOnIndex(): bool
 └── isShownOnForm(): bool
 └── isShownOnDetail(): bool
 └── isReadOnly(Security): bool
 └── isSortable(): bool
 └── isSearchable(): bool
 └── renderValue(mixed $raw): mixed              [value for list]
 └── renderDetailValue(mixed $raw): mixed        [value for show]
```

Capability interfaces (added via trait, checked with `instanceof`):
- `GroupableFieldInterface` → can be used as `groupBy`
- `CopyableFieldInterface` → copy button in the list
- `StackedColumnInterface` → multi-line display in a cell
- `ToggleableFieldInterface` → the user can show/hide the column
- `SummarizableFieldTrait` → `->summarize(TableSummary::sum())`

### 5. Action

Actions are declared in `configureActions()`, `configureBulkActions()`, `configureRowActions()`, `configureModalActions()`.

```
ActionInterface
 └── getName(): string
 └── getLabel(): string
 └── getRequiredRole(): ?string                  # empty = no restriction

ConditionalActionInterface (optional)
 └── isVisible(entity): bool
 └── isDisabled(entity): bool

LifecycleActionInterface (optional, for BulkAction / ModalAction)
 └── validateUsing(callable): static            # returns ?string (error message)
 └── before(callable): static                   # hook before execute
 └── after(callable): static                    # hook after execute

ModalAction
 └── form([Field, …]): static                   # modal form fields
 └── handle(callable): static                   # (entity, data, em) => void
 └── skipRecordPermissionCheck(): static        # opt out of default canEditRecord check
```

### 6. Filter

```
FilterInterface
 └── applyTo(QueryBuilder $qb, mixed $value, string $alias): void

AbstractFilter
 └── withAlias(string): static                  # clone-pattern (immutable)
 └── withField(string): static
```

Filters are applied by `buildFilteredQueryBuilder()` in `AbstractResource` before the LiveComponent paginates.

### 7. Infolist

Alternative to `configureFields()` for the show page: a read-only layout with sections, badges, icons, images, nested tables.

```php
Infolist::make([Section::make('title', [
    TextEntry::make('name'),
    BadgeEntry::make('status')->colors(['active' => 'green']),
])->columns(2)])
```

### 8. RelationManager

Embedded CRUD on a parent entity's show/edit page:

```
AbstractRelationManager
 └── $relationship: string                       # property name on the parent entity
 └── configureFields(): FieldCollection
 └── configureActions(): ActionCollection        # CreateAction, EditAction, DeleteAction
 └── getLabel(): string
 └── hasDedicatedPage(): bool                    # optional: dedicated list page
 └── initializeNewEntity(child, parent, user): void  # pre-creation hook
```

---

## HTTP Request Flow

### Example: `GET /admin/product` (list)

```
1. Symfony Router
   ↓  AdminRouteLoader has generated the route admin_resource_list
   ↓  → AdminController::list(resourceSlug: 'product', request)

2. AdminController::list()
   ├── denyAccessUnlessGranted(guard_role)
   ├── registry->getBySlug('product')  → ProductResource
   ├── denyResourcePermission(AdminPermission::List, resource)
   │     → ResourcePermissionVoter::vote()
   │           → resource->canShow() / canEdit() / …
   └── render('@LumineAdmin/resource/list.html.twig', [resource, actions, navigationGroups])

3. Twig: resource/list.html.twig
   ├── extends layout.html.twig          (sidebar, navbar, flash messages)
   └── <twig:ResourceList :resource="resource" />
         → ResourceListComponent (LiveComponent)

4. ResourceListComponent (LiveComponent PHP)
   ├── LiveProps: page, q, sort, dir, filters, showDeleted, groupBy, groupDir, tab
   ├── render():
   │     qb = resource->findDataCollection(em)
   │     qb = resource->buildFilteredQueryBuilder(em, fields, criteria)
   │     paginate(qb)
   │     → render(@LumineAdmin/components/ResourceList.html.twig)
   └── → Table with rows, pagination, filters, bulk actions
```

### Example: `POST /admin/product/new` (create)

```
AdminController::new()
├── denyUnauthorizedAction(resource, 'create')
├── entity = new ProductClass()
├── form = buildEntityForm(fields, entity, resource, 'create')
├── form->handleRequest(request)
├── if valid:
│   ├── finalizeFileUploads(…)        # move() to public/uploads/
│   ├── dispatch(BeforeCreate)
│   │     ← application subscribers can stop propagation
│   ├── em->persist(entity) + em->flush()
│   ├── dispatch(AfterCreate)
│   ├── addFlash('success', …)
│   └── redirect → list | edit | show | new   (depending on _redirect token)
└── else: render new.html.twig (form with errors)
```

---

## Dynamic Routing

`AdminRouteLoader` is a Symfony `routing.route_loader`. It runs once at cache warm-up and generates the following routes from the `lumine_admin.route_prefix` parameter (default `/admin`):

| Route name | Pattern | Controller method |
|---|---|---|
| `admin_dashboard` | `/admin` | `AdminController::dashboard` |
| `admin_dashboard_slug` | `/admin/dashboard/{slug}` | `AdminController::dashboard` |
| `admin_page` | `/admin/page/{pageRouteName}` | `AdminController::page` |
| `admin_resource_list` | `/admin/{resourceSlug}` | `AdminController::list` |
| `admin_resource_new` | `/admin/{resourceSlug}/new` | `AdminController::new` |
| `admin_resource_show` | `/admin/{resourceSlug}/{id}` | `AdminController::show` |
| `admin_resource_edit` | `/admin/{resourceSlug}/{id}/edit` | `AdminController::edit` |
| `admin_resource_delete` | `/admin/{resourceSlug}/{id}/delete` | `AdminController::delete` |
| `admin_resource_restore` | `/admin/{resourceSlug}/{id}/restore` | `AdminController::restore` |
| `admin_resource_force_delete` | `/admin/{resourceSlug}/{id}/force-delete` | `AdminController::forceDelete` |
| `admin_resource_replicate` | `/admin/{resourceSlug}/{id}/replicate` | `AdminController::replicate` |
| `admin_resource_reorder` | `/admin/{resourceSlug}/reorder` | `AdminController::reorder` |
| `admin_resource_export` | `/admin/{resourceSlug}/export` | `AdminController::export` |
| `admin_resource_import` | `/admin/{resourceSlug}/import` | `AdminController::import` |
| `admin_resource_bulk` | `/admin/{resourceSlug}/bulk/{action}` | `AdminController::bulkAction` |
| `admin_resource_relation_list` | `/admin/{resourceSlug}/{id}/relation/{relationship}` | `AdminController::relationList` |
| `admin_resource_relation_new` | `…/relation/{relationship}/new` | `AdminController::relationNew` |
| `admin_resource_relation_edit` | `…/relation/{relationship}/{relId}/edit` | `AdminController::relationEdit` |
| `admin_resource_relation_delete` | `…/relation/{relationship}/{relId}/delete` | `AdminController::relationDelete` |
| `admin_modal_crud_form` | `/admin/{resourceSlug}/modal/{action}` | `AdminController::modalCrudForm` |
| `admin_modal_crud_submit` | `/admin/{resourceSlug}/modal/{action}/submit` | `AdminController::modalCrudSubmit` |
| `admin_modal_action_form` | `/admin/{resourceSlug}/{id}/modal-action/{action}` | `AdminController::modalActionForm` |
| `admin_modal_action_submit` | `…/modal-action/{action}/submit` | `AdminController::modalActionSubmit` |
| `admin_autocomplete` | `/admin/_autocomplete/{resourceSlug}` | `AutocompleteController` |
| `admin_inline_create` | `/admin/_inline-create/{resourceSlug}` | `InlineCreateController` |
| `admin_locale` | `/admin/_locale/{locale}` | `LocaleController` |
| `admin_notifications` | `/admin/_notifications` | `NotificationController` |
| `admin_reactive_form` | `/admin/_reactive-form/{resourceSlug}` | `ReactiveFormController` |

---

## Security

```
HTTP request
 └── denyAccessUnlessGranted(lumine_admin.security.guard_role)  # global, all admin routes
      └── denyResourcePermission(AdminPermission::XYZ, resource, ?entity)
           └── Security::isGranted(permission.value, AdminAuthorizationSubject(resource, entity))
                └── ResourcePermissionVoter::vote()   [priority -255, fallback]
                     ├── resource->canCreate()         # bool|string (role)
                     ├── resource->canEdit()
                     ├── resource->canDelete()
                     ├── resource->canShow()
                     ├── resource->canEditRecord(entity)    # record level
                     └── resource->canDeleteRecord(entity)
```

To override, register a Symfony voter with a priority > -255:

```php
#[AsVoter]
class ProductVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof AdminAuthorizationSubject
            && $subject->resource instanceof ProductResource;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // domain logic
    }
}
```

---

## Frontend Components (Stimulus)

Each Stimulus controller lives in `assets/controllers/` and follows the `lumine_*_controller.js` naming convention.

| Controller | Role |
|---|---|
| `lumine_row_link` | Click on a row → navigate to show |
| `lumine_bulk` | Multi-row checkboxes + bulk action bar |
| `lumine_confirm_modal` | Native HTML dialog for delete confirmation |
| `lumine_modal_action` | Loads the modal action form via Turbo Frame |
| `lumine_modal_crud` | Inline create/edit modal via Turbo Frame |
| `lumine_dirty_form` | Blocks navigation when the form has unsaved changes |
| `lumine_form_guard` | Disables the submit button during submission |
| `lumine_tabs` | Tab navigation inside forms (Section/Tabs) |
| `lumine_wizard` | Multi-step navigation with per-step validation |
| `lumine_autocomplete` | RelationField with debounced search |
| `lumine_inline_create` | Inline creation from a RelationField |
| `lumine_slug` | Generates a slug from a source field |
| `lumine_rich_text` | RichText editor (TipTap / Quill) |
| `lumine_collection` | Symfony CollectionType (add/remove entries) |
| `lumine_repeater` | Typed block repeater |
| `lumine_builder` | Page builder (drag & drop content blocks) |
| `lumine_media_upload` | File upload with preview and DataTransfer |
| `lumine_tags` | Tags field with suggestions |
| `lumine_password` | Password visibility toggle |
| `lumine_clipboard` | Copy value to clipboard |
| `lumine_dropdown` | Dropdown menu with keyboard navigation |
| `lumine_collapsible` | Collapsible section |
| `lumine_toggle` | Boolean toggle switch |
| `lumine_table_columns` | Show/hide columns (localStorage preference) |
| `lumine_reorder` | Drag & drop row reordering |
| `lumine_shortcuts` | Global keyboard shortcuts |
| `lumine_notifications` | Notification panel (polling or Mercure SSE) |
| `lumine_toast` | Animated flash messages |
| `lumine_reactive_form` | Partial form reload via Turbo Frame |
| `lumine_layout` | Sidebar toggle + dark mode |
| `chart` | Chart.js wrapper (bar, line, pie) |

---

## Twig Templates

```
templates/
├── layout.html.twig               # Base: sidebar, navbar, dark mode, flash messages, blocks
├── dashboard.html.twig            # Dashboard page (widgets, filters)
│
├── resource/
│   ├── list.html.twig             # <twig:ResourceList> LiveComponent
│   ├── new.html.twig              # Create form
│   ├── edit.html.twig             # Edit form + relation managers
│   ├── show.html.twig             # Detail view (infolist or fields) + relation managers
│   ├── import.html.twig           # CSV upload + report
│   ├── modal_action_form.html.twig  # Modal action form (Turbo Frame)
│   ├── modal_crud_form.html.twig    # Modal CRUD form (Turbo Frame)
│   ├── inline_create_form.html.twig # RelationField inline create form
│   └── _resource_nav.html.twig    # Resource breadcrumb
│
├── relation/
│   ├── list.html.twig             # Dedicated RelationManager list
│   └── form.html.twig             # Relation create/edit form
│
├── infolist/
│   ├── _infolist.html.twig        # Infolist rendering (sections)
│   └── _entry.html.twig           # Dispatches to the correct partial by Entry type
│
├── components/
│   ├── ResourceList.html.twig     # LiveComponent template: table, filters, pagination
│   ├── GlobalSearch.html.twig     # LiveComponent template: global search
│   ├── sidebar.html.twig          # Sidebar with navigation
│   ├── table.html.twig            # HTML table (rows, columns, groups, summary)
│   ├── pagination.html.twig       # Pagination
│   ├── flash_messages.html.twig   # Flash messages
│   ├── notifications_panel.html.twig
│   ├── stats_card.html.twig       # Metric card (in-resource usage)
│   ├── confirm_delete_modal.html.twig
│   ├── modal_action_modal.html.twig
│   ├── modal_crud_modal.html.twig
│   ├── inline_create_modal.html.twig
│   ├── _form_fields.html.twig     # Form field rendering
│   ├── _section.html.twig         # Section block (columns)
│   ├── _tabs.html.twig            # Form tabs
│   ├── _callout.html.twig         # Informational block
│   ├── _wizard.html.twig          # Multi-step wizard
│   └── widgets/                   # Dashboard widget templates
│       ├── stats_card.html.twig
│       ├── bar_chart.html.twig
│       ├── line_chart.html.twig
│       ├── pie_chart.html.twig
│       └── table_widget.html.twig
│
├── form/
│   └── lumine_form_theme.html.twig  # Symfony form theme (Tailwind)
│
├── data_collector/
│   └── lumine_admin.html.twig     # Symfony Web Debug Toolbar panel
│
└── skeleton/
    └── AdminResource.tpl.php      # Skeleton generated by make:admin:resource
```

---

## Configuration (`config/packages/lumine_admin.yaml`)

```yaml
lumine_admin:
    title: 'My Administration'       # Title displayed in the navbar
    route_prefix: '/admin'           # Prefix for all admin routes
    primary_color: 'indigo'          # Tailwind CSS color (--color-primary-*)
    dark_mode: false                 # Dark mode enabled by default
    locales: ['en', 'fr']            # Languages available in the switcher

    security:
        guard_role: 'ROLE_ADMIN'     # Role required to access /admin
        logout_route: 'app_logout'   # Logout route name

    events:
        enabled: true                # Enable/disable CRUD events
        create: true
        update: true
        delete: true
        replicate: true

    impersonation:
        enabled: false               # Show user switcher (SWITCH_USER)

    audit_log:
        enabled: false               # Enable audit log
        entity_class: null           # FQCN of the application AuditLog entity
```

**Exposed DI parameters** (usable via `#[Autowire(param: '…')]`):
- `lumine_admin.title`
- `lumine_admin.route_prefix`
- `lumine_admin.primary_color`
- `lumine_admin.security`
- `lumine_admin.events`
- `lumine_admin.locales`

---

## Optional Dependencies

| Package | Unlocked feature |
|---|---|
| `phpoffice/phpspreadsheet` | `.xlsx` export |
| `symfony/mercure` | Real-time list updates via SSE |
| `symfony/maker-bundle` | `make:admin:resource` command |

Each is guarded by `class_exists()` or `interface_exists()` in `loadExtension()`.

---

## Tests

```
tests/
├── bootstrap.php                          # PHPUnit initialization
├── Component/                             # WebTestCase integration tests
│   ├── ResourceListComponentTest.php      # List, pagination, sort, filters
│   ├── ResourceListGroupingTest.php       # Row grouping
│   ├── ResourceListMercureTest.php        # Mercure integration
│   ├── ResourceListPollTest.php           # Polling
│   ├── RelationJoinTest.php
│   └── GlobalSearchComponentTest.php
├── Functional/                            # HTTP functional tests (CRUD actions)
│   └── (ActionGroupTest, ExportTest, ImportTest, SecurityTest…)
├── Fixtures/
│   ├── Admin/                             # Test Resources (ProductResource, UserResource…)
│   └── Entity/                            # Doctrine test entities (Product, User, Tag…)
└── app/                                   # Embedded Symfony sandbox application for tests
    ├── composer.json                      # Sandbox app dependencies
    ├── compose.yaml                       # Docker (PHP + PostgreSQL)
    └── …
```

Run the test suite:
```bash
docker exec adminbundle-php-1 php /srv/app/bin/phpunit \
  --configuration /srv/phpunit.xml.dist --testdox
```

---

## Creating a New Resource (checklist)

```php
// 1. Create src/Admin/InvoiceResource.php
#[AsAdminResource(label: 'Invoices', icon: 'document-text', slug: 'invoice', order: 5)]
final class InvoiceResource extends AbstractResource
{
    public function getEntityClass(): string { return Invoice::class; }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('number')->setSortable()->setSearchable(),
            MoneyField::make('total')->setCurrency('EUR')->setSortable(),
            DateTimeField::make('issuedAt')->setSortable(),
            BooleanField::make('paid'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
            ExportAction::make(),
        ]);
    }
}

// 2. Ensure src/Admin/ is autowired/autoconfigured in config/services.yaml:
// App\Admin\:
//     resource: '../src/Admin/'
//     autowire: true
//     autoconfigure: true

// 3. /admin/invoice is available automatically
```

---

## Adding a Custom Modal Action

```php
public function configureModalActions(): ModalActionCollection
{
    return ModalActionCollection::make([
        ModalAction::make('markPaid')
            ->setLabel('Mark as paid')
            ->form([
                DateField::make('paidAt')->setLabel('Payment date'),
            ])
            ->requireRole('ROLE_ACCOUNTANT')
            ->handle(static function (object $record, array $data, EntityManagerInterface $em): void {
                $record->markAsPaid($data['paidAt']);
                // em->flush() is called automatically by the controller (transaction)
            }),
    ]);
}
```

---

## Extending via Events

```php
// src/EventSubscriber/InvoiceAdminSubscriber.php
final class InvoiceAdminSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            AfterCreate::class => 'onAfterCreate',
        ];
    }

    public function onAfterCreate(AfterCreate $event): void
    {
        if (!$event->resource instanceof InvoiceResource) { return; }
        // $event->entity = the created entity
        // send email, notify Slack, etc.
    }
}
```

Stopping propagation in `BeforeCreate` cancels the persist (returns to the form without flush).
