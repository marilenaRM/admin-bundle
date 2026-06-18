# Security Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

LumineAdminBundle has three authorization layers:

1. The global admin guard role configured in `lumine_admin.security.guard_role`.
2. Resource-level hooks such as `canCreate()` and `canEdit()`.
3. Action-level roles configured with `->requireRole()`.

Record-level hooks add a fourth layer for the CRUD operations that act on an existing entity. Hidden fields, read-only fields, tabs, wizards and client-side controls are presentation behavior only; they are not an authorization boundary.

## Global Guard Role

Every generated admin route checks `lumine_admin.security.guard_role` before doing resource-specific work:

```yaml
# config/packages/lumine_admin.yaml
lumine_admin:
    security:
        guard_role: 'ROLE_ADMIN'
        login_route: 'app_login'
```

| Key | Default | Type |
|---|---|---|
| `lumine_admin.security.guard_role` | `'ROLE_ADMIN'` | `string` |

Use this role for the minimum permission required to enter the admin area. Users without this role receive Symfony's normal access-denied handling.

The dashboard, resource list, CRUD routes, import/export routes, bulk routes, relation manager routes and modal action routes all check this global guard.

There is no dedicated `canList()` hook today. Resource list pages are protected by the global guard role, and list data comes from `findDataCollection()`. If list visibility must depend on the current user, constrain the query returned by `findDataCollection()` or split the workflow into separate resources with different guard/action rules.

## Resource Permission Hooks

Override the permission hooks on a resource to restrict a whole operation:

```php
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class UserResource extends AbstractResource
{
    public function canDelete(): bool|string
    {
        return 'ROLE_SUPER_ADMIN';
    }

    public function canEdit(): bool|string
    {
        return $this->security->isGranted('ROLE_MANAGER')
            && $this->security->isGranted('IS_AUTHENTICATED_FULLY');
    }
}
```

Each hook returns `bool|string`:

| Return value | Behavior |
|---|---|
| `true` | Allow the operation. This is the default. |
| `false` | Deny the operation with a 403 response. |
| `string` | Require the returned Symfony role with `denyAccessUnlessGranted()`. |

The sidebar applies `canShow()` before rendering resource links. A resource is hidden when the hook returns `false`, or when it returns a role that the current user does not have. This is presentation behavior only: generated routes keep enforcing their existing server-side authorization independently.

`AbstractResource` receives Symfony's `Security` service through autowiring. Use `$this->security` inside resource subclasses when a role string is not expressive enough.

## CRUD Authorization Matrix

For primary CRUD actions, authorization is checked in this order:

1. `lumine_admin.security.guard_role`
2. the action is configured in `configureActions()`
3. the resource-level hook
4. the action role from `->requireRole()`
5. the record-level hook when the route acts on an existing record

| Operation | Action required | Resource hook | Record hook |
|---|---|---|---|
| Create | `CreateAction` | `canCreate()` | none |
| Show | `ShowAction` | `canShow()` | `canShowRecord(object $record)` |
| Edit | `EditAction` | `canEdit()` | `canEditRecord(object $record)` |
| Delete | `DeleteAction` | `canDelete()` | `canDeleteRecord(object $record)` |
| Restore | `DeleteAction` | `canDelete()` | none |

Example:

```php
use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;

public function configureActions(): ActionCollection
{
    return ActionCollection::make([
        EditAction::make(),
        DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
    ]);
}

public function canDelete(): bool|string
{
    return 'ROLE_SUPER_ADMIN';
}

public function canEditRecord(object $record): bool
{
    if (!$record instanceof User) {
        return true;
    }

    return !in_array('ROLE_SUPER_ADMIN', $record->getRoles(), true)
        || $this->security->isGranted('ROLE_SUPER_ADMIN');
}
```

The resource-level hook applies to the route. The record-level hook applies after the entity is loaded.

## Record-Level Hooks

Record-level hooks are boolean only:

```php
public function canShowRecord(object $record): bool
{
    return $record->isPublished() || $this->security->isGranted('ROLE_EDITOR');
}

public function canEditRecord(object $record): bool
{
    return !$record->isLocked();
}

public function canDeleteRecord(object $record): bool
{
    return !$record->isSystemRecord();
}
```

They are used by the generated show, edit and delete routes. The list LiveComponent also calls them to decide whether the built-in show, edit, delete and restore controls should be rendered for each row.

Do not put expensive per-row queries in these hooks unless the resource list size is controlled. The list calls them for every rendered row.

## Data Actions

### Export

`ExportAction` is configured through `configureActions()`:

```php
use Sensiolabs\LumineAdminBundle\Action\ExportAction;

ExportAction::make()->withFormats(['csv', 'xlsx']);
```

The export endpoint checks the global guard role, requires `ExportAction` to be configured, checks `canShow()`, applies `ExportAction::requireRole()` when set and rejects formats not declared by `withFormats()`. It exports list fields using the current search, sort and filter query parameters.

Record-level `canShowRecord()` is not applied to each exported row by the current implementation. If exports must exclude records per user, enforce that in `findDataCollection()` or a Doctrine-level query restriction.

### Global Search

Global search is available only for resources that opt in with `isGloballySearchable()`. The search component checks `canShow()` before querying a resource: `false` excludes the resource, and a returned role string must be granted. Record-level `canShowRecord()` is not evaluated for each result, so per-user result filtering belongs in `findDataCollection()` or in the query used by the resource.

### Import

`ImportAction` must be configured before the import route can be used:

```php
use Sensiolabs\LumineAdminBundle\Action\ImportAction;

ImportAction::make()
    ->withColumns(['name', 'email'])
    ->withHandler($handler)
    ->requireRole('ROLE_MANAGER');
```

Authorization checks:

1. the global guard role
2. the action is configured
3. `canCreate()`
4. the import action role from `->requireRole()`
5. a valid CSRF token for submitted CSV files

The import handler is application code. Validate every submitted value and enforce entity invariants there or in your domain model.

## Bulk Actions

Bulk actions are configured separately from primary actions:

```php
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;

public function configureBulkActions(): BulkActionCollection
{
    return BulkActionCollection::make([
        BulkAction::make('publish', $handler)->requireRole('ROLE_EDITOR'),
    ]);
}
```

The bulk endpoint checks:

1. the global guard role
2. the bulk action exists
3. the bulk action role from `->requireRole()`
4. a valid CSRF token

Bulk actions do not automatically call `canEditRecord()` or `canDeleteRecord()` for every selected ID. `BulkDeleteAction` deletes or soft-deletes the submitted IDs. Custom bulk handlers should reload the affected records and enforce record-level rules when needed.

## Row Actions

Row actions generate links from records:

```php
use Sensiolabs\LumineAdminBundle\Action\RowAction;

RowAction::make('open_storefront')
    ->setRoute('product_show', fn (object $record) => ['id' => $record->getId()]);
```

They do not execute code inside the bundle. Authorization belongs to the target route.

`RowAction::requireRole()` exists on the builder, but current list rendering does not hide row actions based on that role and there is no bundle endpoint that enforces it. If a row action points to sensitive behavior, protect the target Symfony route with normal security rules or voters.

## Modal Actions

Modal actions are record-level forms submitted through generated bundle routes:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Field\TextField;

ModalAction::make('cancelOrder')
    ->form([
        TextField::new('reason'),
    ])
    ->action(static function (object $record, array $data, EntityManagerInterface $em): void {
        $record->cancel($data['reason']);
    })
    ->requireRole('ROLE_MANAGER');
```

The modal form and submit routes check:

1. the global guard role
2. the modal action exists
3. the modal action role from `->requireRole()`
4. form validity on submit

Modal actions do not currently call `canEditRecord()` or another resource record-level hook. Enforce record-specific authorization in the modal handler, in a dedicated role, or in domain methods that reject invalid state transitions.

## Relation Managers

Relation manager routes check the global guard role. Delete routes also require a CSRF token.

Relation managers do not currently have dedicated permission hooks. Register relation managers only for workflows that are safe for every user who can access the parent resource, or enforce stricter rules in entity methods, validators or separate application routes.

For edit and delete, the controller verifies child ownership when Doctrine metadata exposes `mappedBy` or `inversedBy` mapping information from the parent association. This ownership check prevents obvious cross-parent URL tampering in supported mappings, but it is not a complete authorization policy.

## Hidden and Read-Only Fields

Field visibility and read-only configuration control the generated UI:

```php
DateTimeField::new('createdAt')
    ->hideOnForm();

TextField::new('internalNote')
    ->hideWhen(fn (Security $security) => !$security->isGranted('ROLE_MANAGER'));

DateTimeField::new('approvedAt')
    ->readOnlyWhen(fn () => true);
```

These methods are UX behavior, not security:

- hidden fields are omitted from the rendered view where they are hidden;
- read-only fields are rendered as disabled form controls when the form type supports it;
- tabs, wizards and collapsible sections only change presentation;
- browser users can still craft HTTP requests manually.

Use resource hooks, action roles, Symfony voters, entity setters, validation constraints and Doctrine query restrictions to protect data. Treat field visibility as a way to reduce clutter and avoid accidental edits, not as a way to authorize access.

## Recommended Policy Shape

Keep the layers simple:

- use `security.guard_role` for broad admin access;
- use `canCreate()`, `canEdit()`, `canDelete()` and `canShow()` for operation-level restrictions;
- use `->requireRole()` when one configured action needs a stricter role than the resource default;
- use record-level hooks for per-entity CRUD rules;
- use application handlers or domain methods for bulk, modal, import and custom workflows;
- keep sensitive data out of list/detail queries when a user must not see it.
