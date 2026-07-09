<?php

/**
 * Role-based security — different roles per action.
 *
 * ROLE_ADMIN can create and edit.
 * ROLE_SUPER_ADMIN is required to delete.
 * ShowAction has no role restriction beyond the global guard_role.
 */

declare(strict_types=1);

namespace App\Admin;

use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EmailField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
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
            ShowAction::make(),
            EditAction::make()->requireRole('ROLE_ADMIN'),
            // Delete requires a stricter role than the global guard
            DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
