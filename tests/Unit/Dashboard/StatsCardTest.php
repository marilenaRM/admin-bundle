<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Resource\ResourceListState;

final class StatsCardTest extends TestCase
{
    public function testStatsCardResolvesCallableWithActiveDashboardFilters(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters([
            'start_date' => '2026-01-01',
        ]);

        $widget = StatsCard::make('Orders')
            ->withValue(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): int {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return 42;
            });

        $widget->resolveCallable($em, $filters);

        self::assertSame(42, $widget->getValue());
    }

    public function testStatsCardResolvesCallableWithResourceListState(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $state = new ResourceListState('laptop', ['inStock' => '1']);

        $widget = StatsCard::make('Products')
            ->withValue(static function (EntityManagerInterface $receivedEm, ResourceListState $receivedState) use ($em, $state): int {
                self::assertSame($em, $receivedEm);
                self::assertSame($state, $receivedState);

                return 1;
            });

        $widget->resolveResourceCallable($em, $state);

        self::assertSame(1, $widget->getValue());
    }
}
