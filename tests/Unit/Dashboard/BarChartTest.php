<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\ChartWidgetInterface;

final class BarChartTest extends TestCase
{
    public function testMakeReturnsBarChartInstance(): void
    {
        $widget = BarChart::make('Revenue');

        self::assertInstanceOf(BarChart::class, $widget);
        self::assertInstanceOf(ChartWidgetInterface::class, $widget);
    }

    public function testGetLabelReturnsConfiguredLabel(): void
    {
        $widget = BarChart::make('Monthly Revenue');

        self::assertSame('Monthly Revenue', $widget->getLabel());
    }

    public function testGetTypeReturnsBarChart(): void
    {
        $widget = BarChart::make('Revenue');

        self::assertSame('bar_chart', $widget->getType());
    }

    public function testWithDataSetsLabelsAndValues(): void
    {
        $widget = BarChart::make('Orders')
            ->withData(['Jan' => 10, 'Feb' => 20, 'Mar' => 30]);

        self::assertSame(['Jan', 'Feb', 'Mar'], $widget->getLabels());
        self::assertSame([10, 20, 30], $widget->getValues());
    }

    public function testWithColorsStoresColors(): void
    {
        $widget = BarChart::make('Orders')
            ->withColors(['#ff0000', '#00ff00', '#0000ff']);

        self::assertSame(['#ff0000', '#00ff00', '#0000ff'], $widget->getColors());
    }

    public function testEmptyDatasetReturnsEmptyLabelsAndValues(): void
    {
        $widget = BarChart::make('Orders')->withData([]);

        self::assertSame([], $widget->getLabels());
        self::assertSame([], $widget->getValues());
        self::assertSame([], $widget->getColors());
    }

    public function testWithDataAcceptsClosure(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters(['start_date' => '2026-01-01']);

        $widget = BarChart::make('Revenue')
            ->withData(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): array {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return ['Q1' => 100, 'Q2' => 200];
            });

        // Before resolving, labels/values come from rawData (empty since it's a Closure)
        self::assertSame([], $widget->getLabels());
        self::assertSame([], $widget->getValues());

        $widget->resolveCallable($em, $filters);

        self::assertSame(['Q1', 'Q2'], $widget->getLabels());
        self::assertSame([100, 200], $widget->getValues());
    }

    public function testResolveCallableWithNullFilters(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);

        $widget = BarChart::make('Revenue')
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

        $widget = BarChart::make('Revenue')
            ->withData(['Static' => 99]);

        $widget->resolveCallable($em);

        // Array data must not be replaced by closure resolution
        self::assertSame(['Static'], $widget->getLabels());
        self::assertSame([99], $widget->getValues());
    }

    public function testNewFactoryEmitsDeprecation(): void
    {
        $triggered = false;
        set_error_handler(static function (int $errno, string $errstr) use (&$triggered): bool {
            if ($errno === \E_USER_DEPRECATED && str_contains($errstr, 'BarChart::make()')) {
                $triggered = true;
            }

            return true;
        });

        try {
            BarChart::make('Revenue');
        } finally {
            restore_error_handler();
        }

        self::assertTrue($triggered, 'Expected E_USER_DEPRECATED for BarChart::make()');
    }

    public function testWithDataReturnsSelf(): void
    {
        $widget = BarChart::make('Revenue');

        self::assertSame($widget, $widget->withData([]));
    }

    public function testWithColorsReturnsSelf(): void
    {
        $widget = BarChart::make('Revenue');

        self::assertSame($widget, $widget->withColors([]));
    }
}
