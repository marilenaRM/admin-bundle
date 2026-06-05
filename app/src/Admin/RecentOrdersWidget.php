<?php

declare(strict_types=1);

namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Dashboard\Widget\AbstractTableWidget;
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
            TextField::new('customerName')->setLabel('Client'),
            MoneyField::new('total')->setLabel('Total')->setCurrency('EUR'),
            TextField::new('status')->setLabel('Statut'),
        ];
    }
}
