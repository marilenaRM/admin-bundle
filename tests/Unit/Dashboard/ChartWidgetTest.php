<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;

final class ChartWidgetTest extends TestCase
{
    /**
     * @param \Closure(): BarChart|LineChart|PieChart $factory
     */
    #[DataProvider('chartWidgets')]
    public function testChartWidgetsExposeConfiguredData(\Closure $factory, string $type): void
    {
        $widget = $factory()
            ->withData(['Pending' => 3, 'Shipped' => 7])
            ->withColors(['#f59e0b', '#10b981']);

        self::assertSame($type, $widget->getType());
        self::assertSame('Orders', $widget->getLabel());
        self::assertSame(['Pending', 'Shipped'], $widget->getLabels());
        self::assertSame([3, 7], $widget->getValues());
        self::assertSame(['#f59e0b', '#10b981'], $widget->getColors());
    }

    /**
     * @param \Closure(): BarChart|LineChart|PieChart $factory
     */
    #[DataProvider('chartWidgets')]
    public function testChartWidgetsResolveCallableData(\Closure $factory, string $type): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters(['start_date' => '2026-01-01']);
        $widget = $factory()
            ->withData(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): array {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return ['Pending' => 5, 'Delivered' => 9];
            });

        $widget->resolveCallable($em, $filters);

        self::assertSame($type, $widget->getType());
        self::assertSame(['Pending', 'Delivered'], $widget->getLabels());
        self::assertSame([5, 9], $widget->getValues());
    }

    /**
     * @return iterable<string, array{\Closure(): BarChart|LineChart|PieChart, string}>
     */
    public static function chartWidgets(): iterable
    {
        yield 'bar' => [static fn (): BarChart => BarChart::make('Orders'), 'bar_chart'];
        yield 'line' => [static fn (): LineChart => LineChart::make('Orders'), 'line_chart'];
        yield 'pie' => [static fn (): PieChart => PieChart::make('Orders'), 'pie_chart'];
    }
}
