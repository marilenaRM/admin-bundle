<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;

final class StatsCardTest extends TestCase
{
    public function testStatsCardResolvesCallableWithActiveDashboardFilters(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters([
            'start_date' => '2026-01-01',
        ]);

        $widget = StatsCard::new('Orders')
            ->withValue(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): int {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return 42;
            });

        $widget->resolveCallable($em, $filters);

        self::assertSame(42, $widget->getValue());
    }
}
