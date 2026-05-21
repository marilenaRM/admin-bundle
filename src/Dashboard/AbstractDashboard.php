<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Dashboard;

use Maruf\AdminBundle\Dashboard\Widget\WidgetInterface;

abstract class AbstractDashboard
{
    /** @return WidgetInterface[] */
    abstract public function configureWidgets(): array;
}
