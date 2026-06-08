<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Commandes', icon: 'shopping-cart', order: 4)]
final class OrderResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Order::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('customerName')
                ->setLabel('Client')
                ->setSortable()
                ->setSearchable(),
            TextField::new('status')
                ->setLabel('Statut')
                ->setSortable(),
            MoneyField::new('total')
                ->setLabel('Total')
                ->setCurrency('EUR')
                ->setSortable(),
            TextField::new('cancelledReason')
                ->setLabel('Raison annulation')
                ->hideOnIndex(),
            DateTimeField::new('createdAt')
                ->setLabel('Créé le')
                ->setSortable()
                ->hideOnForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public function configureModalActions(): ModalActionCollection
    {
        return ModalActionCollection::make([
            ModalAction::make('cancelOrder')
                ->setLabel('Annuler')
                ->setIcon('x-circle')
                ->form([
                    TextareaField::new('reason')
                        ->setLabel("Raison d'annulation"),
                ])
                ->action(fn (object $record, array $data, EntityManagerInterface $em) => $record->cancel($data['reason'])),
        ]);
    }
}
