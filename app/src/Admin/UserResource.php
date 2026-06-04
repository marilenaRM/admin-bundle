<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EmailField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\PasswordField;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Utilisateurs', icon: 'user', order: 1)]
final class UserResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return User::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            Tabs::make()
                ->tab('Profil', [
                    TextField::new('name')
                        ->setLabel('Nom')
                        ->setSortable()
                        ->setSearchable(),
                    EmailField::new('email')
                        ->setSortable()
                        ->setSearchable(),
                ])
                ->tab('Statut', [
                    BooleanField::new('isActive')
                        ->setLabel('Actif'),
                    DateTimeField::new('createdAt')
                        ->setLabel('Créé le')
                        ->setSortable()
                        ->readOnlyWhen(fn () => true),
                ])
                ->tab('Sécurité', [
                    PasswordField::make('password')
                        ->setLabel('Mot de passe')
                        ->withConfirmation()
                        ->hashOnSave(static fn (string $v): string => password_hash($v, PASSWORD_BCRYPT))
                        ->hideOnIndex()
                        ->hideOnDetail(),
                ]),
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
}
