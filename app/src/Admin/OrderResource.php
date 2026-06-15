<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\RelationField;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\Wizard;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Commandes', icon: 'shopping-cart', order: 15)]
final class OrderResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Order::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            Wizard::make()
                ->step('Client', [
                    RelationField::forEntity('customer', User::class),
                    EnumField::forEnum('status', OrderStatus::class)
                        ->colors([
                            'pending'   => 'yellow',
                            'confirmed' => 'blue',
                            'shipped'   => 'purple',
                            'delivered' => 'green',
                            'cancelled' => 'red',
                        ]),
                ])
                ->step('Informations', [
                    DateTimeField::new('createdAt')
                        ->setLabel('Date')
                        ->readOnlyWhen(fn() => true),
                ]),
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

    public function configureModalActions(): ModalActionCollection
    {
        return ModalActionCollection::make([
            ModalAction::make('cancelOrder')
                ->setLabel('Annuler la commande')
                ->setIcon('x-circle')
                ->form([
                    TextareaField::new('reason')->setLabel('Raison'),
                ])
                ->action(fn (object $record, array $data, EntityManagerInterface $em) => $record->cancel($data['reason']))
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }

    public function configureRelationManagers(): array
    {
        return [OrderItemRelationManager::class];
    }
}
