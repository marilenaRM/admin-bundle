<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationItemInterface;

abstract class AbstractDashboard
{
    /** @return WidgetInterface[] */
    abstract public function configureWidgets(): array;

    /** @return NavigationItemInterface[] */
    public function configureNavigation(): array
    {
        return [];
    }

    /** @return DashboardFilter[] */
    public function configureFilters(): array
    {
        return [];
    }
}
