# Security Reference

For the public API and backward compatibility contract, see the [Public API and BC policy](public-api.md).

LumineAdminBundle has three authorization layers:

1. The global admin guard role configured in `lumine_admin.security.guard_role`.
2. Symfony voters receiving an admin permission and a resource/record subject.
3. Action-level roles configured with `->requireRole()`.

The bundle's low-priority voter maps permission decisions to the resource hooks as a fallback. Hidden fields, read-only fields, tabs, wizards and client-side controls are presentation behavior only; they are not an authorization boundary.

## Prioritized Symfony Voters

Every resource and record authorization check uses an `AdminAuthorizationSubject`:

```php
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;

$security->isGranted(
    AdminPermission::Edit->value,
    new AdminAuthorizationSubject($resource, $record),
);
```

Available permissions are `List`, `View`, `Create`, `Edit`, `Delete`, `Restore`, `Export` and `Import`. The record is `null` for resource-level decisions such as sidebar visibility, list access and create.

The default `ResourcePermissionVoter` is registered with priority `-255`. Applications can override it with an ordinary Symfony voter and the `priority` access-decision strategy:

```yaml
# config/packages/security.yaml
security:
    access_decision_manager:
        strategy: priority
        allow_if_all_abstain: false
```

```php
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ProductAdminVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof AdminAuthorizationSubject
            && $subject->resource->getEntityClass() === Product::class
            && AdminPermission::tryFrom($attribute) !== null;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        return AdminPermission::from($attribute) !== AdminPermission::Delete
            || ($subject->record instanceof Product && $subject->record->getOwner() === $token->getUser());
    }
}
```

With `priority`, the first non-abstaining voter decides. Application voters use the normal autoconfigured priority `0`, so they run before the bundle fallback. Do not use the default `affirmative` strategy for overrides: a grant from the fallback voter would outvote an application denial.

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

## Custom Page Roles

Custom pages always enforce the global guard. Their optional `AsAdminPage(role: 'ROLE_REPORTS')` metadata adds a second Symfony role check. The sidebar omits pages whose role is not granted, and the generated page controller repeats the check so a direct URL request returns 403.

The page role protects rendering the page itself. Any application route used by forms or links inside that Twig template must enforce its own authorization and CSRF rules.

The dashboard, resource list, CRUD routes, import/export routes, bulk routes, relation manager routes and modal action routes all check this global guard.

Resource list pages and sidebar entries both require `LUMINE_ADMIN_LIST`. List data comes from `findDataCollection()`; per-record data restrictions still belong in that query or in a Doctrine-level restriction because rendering permissions does not remove rows from the result set.

## Fallback Resource Permission Hooks

Override the permission hooks on a resource for simple rules that do not justify a dedicated application voter:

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

The fallback voter applies `canShow()` to `List`, `View` and `Export`; `canCreate()` to `Create` and `Import`; and the matching hooks to edit/delete/restore. Navigation and generated routes enforce the same voter decisions.

`AbstractResource` receives Symfony's `Security` service through autowiring. Use `$this->security` inside resource subclasses when a role string is not expressive enough.

## CRUD Authorization Matrix

For primary CRUD actions, authorization is checked in this order:

1. `lumine_admin.security.guard_role`
2. the action is configured in `configureActions()`
3. the resource-level voter decision
4. the action role from `->requireRole()`
5. the voter decision with the record when the route acts on an existing record

| Operation | Action required | Resource permission | Record decision |
|---|---|---|---|
| Create | `CreateAction` | `LUMINE_ADMIN_CREATE` | none |
| Show | `ShowAction` | `LUMINE_ADMIN_VIEW` | same permission with record |
| Edit | `EditAction` | `LUMINE_ADMIN_EDIT` | same permission with record |
| Delete | `DeleteAction` | `LUMINE_ADMIN_DELETE` | same permission with record |
| Restore | `DeleteAction` | `LUMINE_ADMIN_RESTORE` | same permission with record |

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

The resource-level decision applies before loading a record. The record decision applies after the entity is loaded.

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

The fallback voter uses them for generated show, edit and delete routes. The list LiveComponent asks the same voter attributes to decide whether the built-in show, edit, delete and restore controls should be rendered for each row.

Do not put expensive per-row queries in these hooks unless the resource list size is controlled. The list calls them for every rendered row.

## Data Actions

### Export

`ExportAction` is configured through `configureActions()`:

```php
use Sensiolabs\LumineAdminBundle\Action\ExportAction;

ExportAction::make()->withFormats(['csv', 'xlsx']);
```

The export endpoint checks the global guard role, requires `ExportAction` to be configured, checks `LUMINE_ADMIN_EXPORT`, applies `ExportAction::requireRole()` when set and rejects formats not declared by `withFormats()`. It exports list fields using the current search, sort and filter query parameters.

Record-level `canShowRecord()` is not applied to each exported row by the current implementation. If exports must exclude records per user, enforce that in `findDataCollection()` or a Doctrine-level query restriction.

### Global Search

Global search is available only for resources that opt in with `isGloballySearchable()`. The search component checks `LUMINE_ADMIN_LIST` before querying a resource and `LUMINE_ADMIN_VIEW` for every returned record.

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
3. `LUMINE_ADMIN_IMPORT`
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

Only after those checks does it run `validateUsing()`, `before()`, the handler and `after()` inside the action transaction. Lifecycle validators are business invariants, not authorization replacements.

`BulkDeleteAction` applies `LUMINE_ADMIN_DELETE` to every selected record and skips denied records. Custom bulk handlers remain responsible for their own record-level voter checks because their business intent is application-defined.

## Row Actions

Row actions generate links from records:

```php
use Sensiolabs\LumineAdminBundle\Action\RowAction;

RowAction::make('open_storefront')
    ->setRoute('product_show', fn (object $record) => ['id' => $record->getId()]);
```

They do not execute code inside the bundle. Authorization belongs to the target route.

`RowAction::requireRole()` is applied when rendering the list; `visibleWhen()` and `disabledWhen()` are evaluated for each record. Row actions remain links without a bundle execution endpoint, so protect the target Symfony route with normal security rules or voters.

## Modal Actions

Modal actions are record-level forms submitted through generated bundle routes:

```php
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Field\TextField;

ModalAction::make('cancelOrder')
    ->form([
        TextField::make('reason'),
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
4. `LUMINE_ADMIN_EDIT` for the record unless the action opts out
5. form validity on submit

Only after those checks does a submit run `validateUsing()`, `before()`, the handler and `after()` inside the action transaction. Lifecycle validators are business invariants, not authorization replacements.

Modal actions apply `LUMINE_ADMIN_EDIT` to their record by default. `skipRecordPermissionCheck()` remains an explicit opt-out for workflows whose authorization is entirely handled by the modal action role or handler.

All generated action endpoints re-evaluate `visibleWhen()` and `disabledWhen()` immediately before execution. These callbacks must be deterministic authorization-adjacent state checks, not a replacement for voters. Bulk callbacks receive the resolved selected records; modal and CRUD callbacks receive the addressed record.

## Relation Managers

Relation manager routes check the global guard role. Delete routes also require a CSRF token.

Relation managers do not currently have dedicated permission hooks. Register relation managers only for workflows that are safe for every user who can access the parent resource, or enforce stricter rules in entity methods, validators or separate application routes.

For edit and delete, the controller verifies child ownership when Doctrine metadata exposes `mappedBy` or `inversedBy` mapping information from the parent association. This ownership check prevents obvious cross-parent URL tampering in supported mappings, but it is not a complete authorization policy.

## Field-Level Permissions

Any field implementing `SecuredFieldInterface` (all fields extending `AbstractField` via `SecuredFieldTrait`) can be gated with `->setPermission()`:

```php
use Symfony\Component\ExpressionLanguage\Expression;

NumberField::make('salary')
    ->setPermission('ROLE_HR');

TextField::make('internalNote')
    ->setPermission(new Expression('is_granted("ROLE_MANAGER")'));
```

```php
interface SecuredFieldInterface
{
    public function setPermission(string|object $permission): static;

    public function getPermission(): string|object|null;
}
```

`$permission` accepts a Symfony role string or a `Symfony\Component\ExpressionLanguage\Expression` instance; any other type throws `\InvalidArgumentException`. Unlike `hideWhen()`, this is a genuine authorization boundary: `FieldCollection` and `FormSectionBuilder` call `$security->isGranted($permission)` for every field before building the list, form and detail views, so a field whose permission is not granted to the current user is filtered out of `getListFields()`, `getFormFields()`, `getDetailFields()`, `getSearchableFields()` and `getSortableFields()` — it never reaches rendering, form binding or submission handling.

Field-level permissions apply independently of resource- and record-level authorization; a field can be hidden from a user who otherwise has `LUMINE_ADMIN_EDIT` on the record.

## Security Expressions

`->requireRole()` on actions and `->setPermission()` on fields and navigation items (`NavigationGroup`, `NavigationLink`, `NavigationDashboard`) all accept `string|object`, where the object is a `Symfony\Component\ExpressionLanguage\Expression`:

```php
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Symfony\Component\ExpressionLanguage\Expression;

DeleteAction::make()
    ->requireRole(new Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_OWNER")'));
```

`symfony/expression-language` is an **optional dependency**. It is not required to install or use the bundle; it is only required to pass an `Expression` instead of a plain role string. Every call site that resolves a plain `string|object|null` permission ultimately calls `$security->isGranted($permission)`, so evaluating an `Expression` also depends on Symfony's own `ExpressionVoter`, which SecurityBundle registers automatically when `symfony/expression-language` is present.

The bundle's own `ResourcePermissionVoter` — used for the `bool|string|object` returned by fallback resource hooks such as `canShow()` and `canEditRecord()` (see [Fallback Resource Permission Hooks](#fallback-resource-permission-hooks)) — evaluates expressions itself and guards the missing package explicitly:

```php
if (!class_exists(\Symfony\Component\ExpressionLanguage\ExpressionLanguage::class)) {
    throw new \LogicException(
        'Using a Symfony Expression as a permission requires the "symfony/expression-language" package. '
        . 'Install it with: composer require symfony/expression-language'
    );
}
```

Inside an expression evaluated by `ResourcePermissionVoter`, these variables are available:

| Variable | Value |
|---|---|
| `user` | `$token->getUser()` |
| `subject` | the record being authorized (`AdminAuthorizationSubject::$record`), or `null` |
| `object` | the full `AdminAuthorizationSubject` (gives access to `object.resource` and `object.record`) |
| `token` | the current `TokenInterface` |

An `is_granted(role, ...)` function is also registered for use inside these expressions:

```php
public function canDelete(): bool|string|object
{
    return new Expression('is_granted("ROLE_ADMIN") or object.record === null');
}
```

Install the optional dependency before using `Expression` anywhere in resource, field, action or navigation configuration:

```bash
composer require symfony/expression-language
```

Without it, passing an `Expression` to a resource permission hook throws the `\LogicException` above; passing one to `setPermission()` or `requireRole()` is only meaningful once `ExpressionVoter` is registered, which itself requires the same package.

## Hidden and Read-Only Fields

Field visibility and read-only configuration control the generated UI:

```php
DateTimeField::make('createdAt')
    ->hideOnForm();

TextField::make('internalNote')
    ->hideWhen(fn (Security $security) => !$security->isGranted('ROLE_MANAGER'));

DateTimeField::make('approvedAt')
    ->readOnlyWhen(fn () => true);
```

These methods are UX behavior, not security:

- hidden fields are omitted from the rendered view where they are hidden;
- read-only fields are rendered as disabled form controls when the form type supports it;
- tabs, wizards and collapsible sections only change presentation;
- browser users can still craft HTTP requests manually.

Use resource hooks, action roles, Symfony voters, entity setters, validation constraints and Doctrine query restrictions to protect data. Treat field visibility as a way to reduce clutter and avoid accidental edits, not as a way to authorize access. `setPermission()` (see [Field-Level Permissions](#field-level-permissions)) is different: it is enforced by `FieldCollection`/`FormSectionBuilder` before rendering and does act as an authorization boundary for the field itself.

## Recommended Policy Shape

Keep the layers simple:

- use `security.guard_role` for broad admin access;
- prefer application voters for domain authorization and use resource hooks only as the default fallback;
- use `->requireRole()` when one configured action needs a stricter role than the resource default;
- use record-level hooks for per-entity CRUD rules;
- use application handlers or domain methods for bulk, modal, import and custom workflows;
- keep sensitive data out of list/detail queries when a user must not see it.
