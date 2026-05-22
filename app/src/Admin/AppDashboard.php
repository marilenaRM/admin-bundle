<?php

declare(strict_types=1);

namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

final class AppDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [
            StatsCard::new('Total Products', 150)
                ->withDescription('All products in catalogue'),
            StatsCard::new('Active Users', 42),
            PieChart::new('Product Status')
                ->withData(['In stock' => 98, 'Out of stock' => 52])
                ->withColors(['#10b981', '#ef4444']),
            PieChart::new('User Roles')
                ->withData(['Admin' => 3, 'Editor' => 12, 'Viewer' => 27]),
        ];
    }
}
