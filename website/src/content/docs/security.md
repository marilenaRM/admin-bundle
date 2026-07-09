---
title: Security
description: Per-resource guard role, per-action roles, per-field visibility, and resource-level permission hooks.
---

## Global guard role

The `security.guard_role` key in `lumine_admin.yaml` applies to **every** admin page. Any user without this role is redirected to the login route.

```yaml
lumine_admin:
    security:
        guard_role: 'ROLE_ADMIN'
        login_route: 'app_login'
```

---

## Per-action role

Restrict individual actions more strictly with `->requireRole()`:

```php
use Sensiolabs\LumineAdminBundle\Action\{ActionCollection, CreateAction, DeleteAction, EditAction, ShowAction};

public function configureActions(): ActionCollection
{
    return ActionCollection::make([
        CreateAction::make()->requireRole('ROLE_ADMIN'),
        ShowAction::make(),                                    // accessible to all ROLE_ADMIN
        EditAction::make()->requireRole('ROLE_ADMIN'),
        DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
    ]);
}
```

---

## Resource-level permission hooks

Override `canCreate()`, `canEdit()`, `canDelete()`, or `canShow()` on your resource for dynamic conditions. The return type is `bool|string`:

- `true` — allow (default)
- `false` — deny (403)
- `string` — require the given Symfony role

```php
// String role: delegates to denyAccessUnlessGranted()
public function canDelete(): bool|string
{
    return 'ROLE_SUPER_ADMIN';
}

// Dynamic condition via injected Security
public function canEdit(): bool|string
{
    return $this->security->isGranted('ROLE_ADMIN')
        && $this->security->isGranted('IS_AUTHENTICATED_FULLY');
}
```

`$this->security` is automatically injected into every resource. Resource-level checks run before `->requireRole()` when both are set.

---

## Per-field permissions

### `hideWhen()`

Hides the field completely from all views (index, form, detail) when the condition is true:

```php
TextField::make('internalNote')
    ->hideWhen(fn (Security $s) => !$s->isGranted('ROLE_SUPER_ADMIN'))
```

### `readOnlyWhen()`

Makes the field visible but disables the form input:

```php
TextField::make('email')
    ->readOnlyWhen(fn (Security $s) => !$s->isGranted('ROLE_ADMIN'))
```

The callable receives the Symfony `Security` service as its only argument.

---

## Bulk action role

Custom bulk actions can also require a role:

```php
BulkDeleteAction::make()->requireRole('ROLE_ADMIN')
```

---

## Row action role

```php
RowAction::make('send_email')
    ->setLabel('Send email')
    ->setRoute('app_user_send_email', fn ($entity) => ['id' => $entity->getId()])
    ->requireRole('ROLE_ADMIN')
```
