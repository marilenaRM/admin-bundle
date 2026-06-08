<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\OrderStatus;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class RecentOrdersWidget extends AbstractTableWidget
{
    public function getLabel(): string
    {
        return 'Dernières commandes';
    }

    protected function configureResource(): string
    {
        return OrderResource::class;
    }

    protected function configureLimit(): int
    {
        return 5;
    }

    public function configureColumns(): array
    {
        return [
            TextField::new('customer.name')->setLabel('Client'),
            MoneyField::new('total')->setLabel('Total')->setCurrency('EUR'),
            EnumField::forEnum('status', OrderStatus::class)->setLabel('Statut'),
        ];
    }
}
