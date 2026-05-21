<?php

declare(strict_types=1);

namespace App\Admin;

use Maruf\AdminBundle\Dashboard\AbstractDashboard;
use Maruf\AdminBundle\Dashboard\Widget\PieChart;
use Maruf\AdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            StatsCard::new('Total Products', 150)
                ->description('All products in catalogue'),
            StatsCard::new('Active Users', 42),
            PieChart::new('Product Status')
                ->data(['In stock' => 98, 'Out of stock' => 52])
                ->colors(['#10b981', '#ef4444']),
            PieChart::new('User Roles')
                ->data(['Admin' => 3, 'Editor' => 12, 'Viewer' => 27]),
        ];
    }
}
