<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

final class DashboardRegistry
{
    private ?AbstractDashboard $dashboard = null;

    public function __construct(iterable $dashboards)
    {
        foreach ($dashboards as $dashboard) {
            $this->dashboard = $dashboard;
            break;
        }
    }

    public function get(): ?AbstractDashboard
    {
        return $this->dashboard;
    }
}
