<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EmailField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\PasswordField;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'resource.user.label', icon: 'user', order: 1)]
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
                ->tab('user.tab.profile', [
                    TextField::new('name')
                        ->setLabel('user.field.name')
                        ->setSortable()
                        ->setSearchable(),
                    EmailField::new('email')
                        ->setSortable()
                        ->setSearchable(),
                ])
                ->tab('user.tab.status', [
                    BooleanField::new('isActive')
                        ->setLabel('user.field.is_active'),
                    DateTimeField::new('createdAt')
                        ->setLabel('user.field.created_at')
                        ->setSortable()
                        ->readOnlyWhen(fn () => true),
                ])
                ->tab('user.tab.security', [
                    PasswordField::make('password')
                        ->setLabel('user.field.password')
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
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
            ImportAction::make()
                ->withColumns(['name', 'email', 'roles'])
                ->withHandler(function (array $row, EntityManagerInterface $em): ?string {
                    if (empty($row['name']) || empty($row['email'])) {
                        return 'Columns "name" and "email" are required.';
                    }
                    if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                        return sprintf('Invalid email address: "%s".', $row['email']);
                    }
                    $roles = array_values(array_filter(array_map('trim', explode('|', (string) ($row['roles'] ?? '')))));
                    $user = new User();
                    $user->setName($row['name']);
                    $user->setEmail($row['email']);
                    $user->setPassword('');
                    $user->setRoles($roles);
                    $em->persist($user);
                    return null;
                })
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }

    public function isGloballySearchable(): bool
    {
        return true;
    }

    public function configureGlobalSearchFields(): array
    {
        return ['name', 'email'];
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

    public function canShowRecord(object $record): bool
    {
        return !$record instanceof User
            || $record->isActive()
            || $this->security->isGranted('ROLE_SUPER_ADMIN');
    }

    public function canDeleteRecord(object $record): bool
    {
        if (!$record instanceof User) {
            return true;
        }

        $currentUser = $this->security->getUser();

        return !$currentUser instanceof User || $currentUser->getId() !== $record->getId();
    }
}
