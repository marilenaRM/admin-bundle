<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry;

final class DashboardRegistryTest extends TestCase
{
    public function testGetReturnsNullWhenNoDashboardRegistered(): void
    {
        $registry = new DashboardRegistry([]);

        self::assertNull($registry->get());
    }

    public function testGetReturnsDashboardWhenOneRegistered(): void
    {
        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array
            {
                return [];
            }
        };

        $registry = new DashboardRegistry([$dashboard]);

        self::assertSame($dashboard, $registry->get());
    }

    public function testMultipleDashboardsFailExplicitly(): void
    {
        $first = new FirstTestDashboard();
        $second = new SecondTestDashboard();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Multiple dashboards registered');
        $this->expectExceptionMessage(FirstTestDashboard::class);
        $this->expectExceptionMessage(SecondTestDashboard::class);

        new DashboardRegistry([$first, $second]);
    }
}

final class FirstTestDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}

final class SecondTestDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}
