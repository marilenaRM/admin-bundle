---
title: Role-based security
description: Different roles per action — ROLE_ADMIN for create/edit, ROLE_SUPER_ADMIN for delete.
---

```php
// src/Admin/UserResource.php
use Sensiolabs\LumineAdminBundle\Action\{ActionCollection, CreateAction, DeleteAction, EditAction, ShowAction};
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\{BooleanField, DateTimeField, EmailField, FieldCollection, TextField};
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Users', icon: 'users', order: 1)]
final class UserResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return User::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name')->setSortable()->setSearchable(),
            EmailField::make('email')->setSortable()->setSearchable(),
            BooleanField::make('isActive')->setLabel('Active'),
            DateTimeField::make('createdAt')->setLabel('Created at')->hideOnForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make()->requireRole('ROLE_ADMIN'),
            ShowAction::make(),                               // accessible to all ROLE_ADMIN
            EditAction::make()->requireRole('ROLE_ADMIN'),
            DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
```

## Dynamic permission with `canDelete()`

For conditions that can't be expressed as a simple role string:

```php
public function canDelete(): bool|string
{
    // Only super admins can delete, and only if fully authenticated (no "remember me")
    return $this->security->isGranted('ROLE_SUPER_ADMIN')
        && $this->security->isGranted('IS_AUTHENTICATED_FULLY');
}
```

## Per-field visibility

Hide sensitive fields for non-admins:

```php
TextField::make('internalNote')
    ->hideWhen(fn (Security $s) => !$s->isGranted('ROLE_SUPER_ADMIN'))

TextField::make('email')
    ->readOnlyWhen(fn (Security $s) => !$s->isGranted('ROLE_ADMIN'))
```
