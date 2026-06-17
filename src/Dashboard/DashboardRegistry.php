<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

final class DashboardRegistry
{
    private ?AbstractDashboard $dashboard = null;

    public function __construct(iterable $dashboards)
    {
        foreach ($dashboards as $dashboard) {
            if (null !== $this->dashboard) {
                throw new \LogicException(sprintf(
                    'Multiple dashboards registered: "%s" and "%s". Only one class may extend "%s".',
                    $this->dashboard::class,
                    $dashboard::class,
                    AbstractDashboard::class,
                ));
            }

            $this->dashboard = $dashboard;
        }
    }

    public function get(): ?AbstractDashboard
    {
        return $this->dashboard;
    }
}
