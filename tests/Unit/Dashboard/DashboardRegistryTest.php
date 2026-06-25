<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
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

    public function testGetReturnsFirstDashboardWhenNoDefault(): void
    {
        $first = new SluggedDashboardA();
        $second = new SluggedDashboardB();

        $registry = new DashboardRegistry([$first, $second]);

        self::assertSame($first, $registry->get());
    }

    public function testGetReturnsDefaultDashboard(): void
    {
        $first = new SluggedDashboardA();
        $second = new DefaultSluggedDashboard();

        $registry = new DashboardRegistry([$first, $second]);

        self::assertSame($second, $registry->get());
    }

    public function testGetBySlugReturnsDashboard(): void
    {
        $first = new SluggedDashboardA();
        $second = new SluggedDashboardB();

        $registry = new DashboardRegistry([$first, $second]);

        self::assertSame($first, $registry->getBySlug('dashboard-a'));
        self::assertSame($second, $registry->getBySlug('dashboard-b'));
    }

    public function testGetBySlugReturnsNullWhenNotFound(): void
    {
        $registry = new DashboardRegistry([new SluggedDashboardA()]);

        self::assertNull($registry->getBySlug('unknown'));
    }

    public function testAllReturnsDashboards(): void
    {
        $first = new SluggedDashboardA();
        $second = new SluggedDashboardB();

        $registry = new DashboardRegistry([$first, $second]);

        self::assertSame([$first, $second], $registry->all());
    }

    public function testCountReturnsDashboardCount(): void
    {
        $registry = new DashboardRegistry([new SluggedDashboardA(), new SluggedDashboardB()]);

        self::assertSame(2, $registry->count());
    }

    public function testDuplicateSlugThrowsLogicException(): void
    {
        $first = new SluggedDashboardA();
        $second = new DuplicateSlugDashboard();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('dashboard-a');
        $this->expectExceptionMessage(SluggedDashboardA::class);
        $this->expectExceptionMessage(DuplicateSlugDashboard::class);

        new DashboardRegistry([$first, $second]);
    }

    public function testEmptySlugDoesNotCollide(): void
    {
        $first = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }
        };
        $second = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }
        };

        // Both have empty slug — should NOT throw (no AsDashboard attribute)
        $registry = new DashboardRegistry([$first, $second]);
        self::assertSame(2, $registry->count());
    }
}

#[AsDashboard(slug: 'dashboard-a', label: 'Dashboard A')]
final class SluggedDashboardA extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}

#[AsDashboard(slug: 'dashboard-b', label: 'Dashboard B')]
final class SluggedDashboardB extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}

#[AsDashboard(slug: 'dashboard-a', label: 'Duplicate')]
final class DuplicateSlugDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}

#[AsDashboard(slug: 'default-dashboard', label: 'Default', default: true)]
final class DefaultSluggedDashboard extends AbstractDashboard
{
    public function configureWidgets(): array
    {
        return [];
    }
}
