<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;

abstract class AbstractDashboard
{
    /** @return WidgetInterface[] */
    abstract public function configureWidgets(): array;
}
