<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\ChartWidgetInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;

final class PieChartTest extends TestCase
{
    public function testMakeReturnsPieChartInstance(): void
    {
        $widget = PieChart::make('Status');

        self::assertInstanceOf(PieChart::class, $widget);
        self::assertInstanceOf(ChartWidgetInterface::class, $widget);
    }

    public function testGetLabelReturnsConfiguredLabel(): void
    {
        $widget = PieChart::make('Order Status');

        self::assertSame('Order Status', $widget->getLabel());
    }

    public function testGetTypeReturnsPieChart(): void
    {
        $widget = PieChart::make('Status');

        self::assertSame('pie_chart', $widget->getType());
    }

    public function testWithDataSetsLabelsAndValues(): void
    {
        $widget = PieChart::make('Status')
            ->withData(['Pending' => 5, 'Shipped' => 12, 'Delivered' => 30]);

        self::assertSame(['Pending', 'Shipped', 'Delivered'], $widget->getLabels());
        self::assertSame([5, 12, 30], $widget->getValues());
    }

    public function testWithColorsStoresColors(): void
    {
        $widget = PieChart::make('Status')
            ->withColors(['#f59e0b', '#10b981', '#3b82f6']);

        self::assertSame(['#f59e0b', '#10b981', '#3b82f6'], $widget->getColors());
    }

    public function testEmptyDatasetReturnsEmptyLabelsAndValues(): void
    {
        $widget = PieChart::make('Status')->withData([]);

        self::assertSame([], $widget->getLabels());
        self::assertSame([], $widget->getValues());
        self::assertSame([], $widget->getColors());
    }

    public function testWithDataAcceptsClosure(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters(['category' => 'electronics']);

        $widget = PieChart::make('Categories')
            ->withData(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): array {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return ['Electronics' => 40, 'Clothing' => 25, 'Books' => 35];
            });

        self::assertSame([], $widget->getLabels());

        $widget->resolveCallable($em, $filters);

        self::assertSame(['Electronics', 'Clothing', 'Books'], $widget->getLabels());
        self::assertSame([40, 25, 35], $widget->getValues());
    }

    public function testResolveCallableWithNullFilters(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);

        $widget = PieChart::make('Categories')
            ->withData(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters): array {
                self::assertNull($receivedFilters);

                return ['A' => 1];
            });

        $widget->resolveCallable($em, null);

        self::assertSame(['A'], $widget->getLabels());
        self::assertSame([1], $widget->getValues());
    }

    public function testResolveCallableIsNoopWhenDataIsArray(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);

        $widget = PieChart::make('Categories')
            ->withData(['Fixed' => 7]);

        $widget->resolveCallable($em);

        self::assertSame(['Fixed'], $widget->getLabels());
        self::assertSame([7], $widget->getValues());
    }

    public function testNewFactoryEmitsDeprecation(): void
    {
        $triggered = false;
        set_error_handler(static function (int $errno, string $errstr) use (&$triggered): bool {
            if ($errno === \E_USER_DEPRECATED && str_contains($errstr, 'PieChart::make()')) {
                $triggered = true;
            }

            return true;
        });

        try {
            PieChart::make('Status');
        } finally {
            restore_error_handler();
        }

        self::assertTrue($triggered, 'Expected E_USER_DEPRECATED for PieChart::make()');
    }

    public function testWithDataReturnsSelf(): void
    {
        $widget = PieChart::make('Status');

        self::assertSame($widget, $widget->withData([]));
    }

    public function testWithColorsReturnsSelf(): void
    {
        $widget = PieChart::make('Status');

        self::assertSame($widget, $widget->withColors([]));
    }
}
