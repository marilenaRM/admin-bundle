<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\Dashboards;

use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;

#[AsDashboard(slug: 'default-keys', label: 'Default Keys Fixture')]
final class DefaultKeysDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}
