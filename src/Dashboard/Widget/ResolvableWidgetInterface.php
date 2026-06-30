<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;

interface ResolvableWidgetInterface extends WidgetInterface
{
    public function resolve(EntityManagerInterface $em, ?DashboardFilters $filters): void;
}
