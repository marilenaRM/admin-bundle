<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;

abstract class AbstractDashboard
{
    /** @return WidgetInterface[] */
    abstract public function configureWidgets(): array;

    /** @return NavigationGroup[] */
    public function configureNavigation(): array
    {
        return [];
    }
}
