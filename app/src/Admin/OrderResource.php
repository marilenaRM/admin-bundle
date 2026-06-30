<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ReplicateAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use App\Form\OrderItemType;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\RelationField;
use Sensiolabs\LumineAdminBundle\Field\RepeaterField;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\Wizard;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Table\TableGroup;
use Sensiolabs\LumineAdminBundle\Table\TableGroupCollection;

#[AsAdminResource(label: 'resource.order.label', icon: 'shopping-cart', order: 15)]
final class OrderResource extends AbstractResource
{
    public function __construct()
    {
        parent::__construct();
        // BKL-182: switch to $this->mercure('order/updates') once symfony/mercure-bundle is installed.
        $this->poll(30_000);
    }

    public function getEntityClass(): string
    {
        return Order::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            Wizard::make()
                ->step('order.step.customer', [
                    RelationField::forEntity('customer', User::class, 'name')
                        ->groupable(),
                    EnumField::forEnum('status', OrderStatus::class)
                        ->colors([
                            'pending'   => 'yellow',
                            'confirmed' => 'blue',
                            'shipped'   => 'purple',
                            'delivered' => 'green',
                            'cancelled' => 'red',
                        ])
                        ->groupable(),
                ])
                ->step('order.step.information', [
                    DateTimeField::new('createdAt')
                        ->setLabel('order.field.date')
                        ->setSortable()
                        ->readOnlyWhen(fn() => true)
                        ->groupable(),
                ])
                ->step('order.step.items', [
                    RepeaterField::forType('items', OrderItemType::class)
                        ->allowAdd()
                        ->allowDelete()
                        ->withReorder()
                        ->withColumns([
                            'product' => 'order_item.field.product',
                            'quantity' => 'order_item.field.quantity',
                            'unitPrice' => 'order_item.field.unit_price',
                        ])
                        ->withTotal(),
                ]),
        ]);
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            TextFilter::new('customerName')
                ->withField('customer.name')
                ->setLabel('order.filter.customer_name'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            ReplicateAction::make(),
            DeleteAction::make(),
            ExportAction::make(),
        ]);
    }

    public function configureModalActions(): ModalActionCollection
    {
        return ModalActionCollection::make([
            ModalAction::make('cancelOrder')
                ->setLabel('order.action.cancel_order')
                ->setIcon('x-circle')
                ->form([
                    TextareaField::new('reason')->setLabel('order.field.cancel_reason'),
                ])
                ->visibleWhen(fn (Order $record): bool => OrderStatus::Cancelled !== $record->getStatus())
                ->disabledWhen(fn (Order $record): bool => \in_array($record->getStatus(), [OrderStatus::Shipped, OrderStatus::Delivered], true))
                ->requiresConfirmation()
                ->handle(fn (object $record, array $data, DataProviderInterface $dataProvider) => $record->cancel($data['reason']))
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }

    public function configureTableGroups(): TableGroupCollection
    {
        return TableGroupCollection::make([
            TableGroup::make('createdAt')->withLabel('order.group.order_date'),
            TableGroup::make('status')->withLabel('order.group.status'),
        ]);
    }

    public function configureRelationManagers(): array
    {
        return [OrderItemRelationManager::class];
    }

    public function configureReplicateFields(): array
    {
        return ['items'];
    }
}
