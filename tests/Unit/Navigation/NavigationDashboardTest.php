<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationDashboard;

#[AsDashboard(slug: 'hr', label: 'Human Resources')]
final class NavDashboardHrDashboard extends AbstractDashboard
{
    public function configureWidgets(): array { return []; }
}

#[AsDashboard(slug: '', label: 'Main Dashboard', default: true)]
final class NavDashboardDefaultDashboard extends AbstractDashboard
{
    public function configureWidgets(): array { return []; }
}

final class NavigationDashboardTest extends TestCase
{
    public function testMakeStoresDashboardClass(): void
    {
        $item = NavigationDashboard::make(NavDashboardHrDashboard::class);

        self::assertSame(NavDashboardHrDashboard::class, $item->getDashboardClass());
    }

    public function testMakeWithNoCustomLabelReturnsNull(): void
    {
        $item = NavigationDashboard::make(NavDashboardHrDashboard::class);

        self::assertNull($item->getCustomLabel());
    }

    public function testMakeWithCustomLabelReturnsLabel(): void
    {
        $item = NavigationDashboard::make(NavDashboardHrDashboard::class, label: 'nav.link.hr_dashboard');

        self::assertSame('nav.link.hr_dashboard', $item->getCustomLabel());
    }

    public function testPermissionIsNullByDefault(): void
    {
        $item = NavigationDashboard::make(NavDashboardHrDashboard::class);

        self::assertNull($item->getPermission());
    }

    public function testSetPermissionStoresPermission(): void
    {
        $item = NavigationDashboard::make(NavDashboardHrDashboard::class);
        $result = $item->setPermission('ROLE_ADMIN');

        self::assertSame($item, $result);
        self::assertSame('ROLE_ADMIN', $item->getPermission());
    }

    public function testSetPermissionIsFluentAndReturnsSelf(): void
    {
        $item = NavigationDashboard::make(NavDashboardHrDashboard::class);

        self::assertSame($item, $item->setPermission('ROLE_MANAGER'));
    }
}
