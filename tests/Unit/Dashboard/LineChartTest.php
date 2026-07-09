<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\ChartWidgetInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;

final class LineChartTest extends TestCase
{
    public function testMakeReturnsLineChartInstance(): void
    {
        $widget = LineChart::make('Revenue');

        self::assertInstanceOf(LineChart::class, $widget);
        self::assertInstanceOf(ChartWidgetInterface::class, $widget);
    }

    public function testGetLabelReturnsConfiguredLabel(): void
    {
        $widget = LineChart::make('Weekly Sales');

        self::assertSame('Weekly Sales', $widget->getLabel());
    }

    public function testGetTypeReturnsLineChart(): void
    {
        $widget = LineChart::make('Revenue');

        self::assertSame('line_chart', $widget->getType());
    }

    public function testWithDataSetsLabelsAndValues(): void
    {
        $widget = LineChart::make('Visitors')
            ->withData(['Mon' => 150, 'Tue' => 200, 'Wed' => 175]);

        self::assertSame(['Mon', 'Tue', 'Wed'], $widget->getLabels());
        self::assertSame([150, 200, 175], $widget->getValues());
    }

    public function testWithColorsStoresColors(): void
    {
        $widget = LineChart::make('Visitors')
            ->withColors(['#3b82f6']);

        self::assertSame(['#3b82f6'], $widget->getColors());
    }

    public function testEmptyDatasetReturnsEmptyLabelsAndValues(): void
    {
        $widget = LineChart::make('Visitors')->withData([]);

        self::assertSame([], $widget->getLabels());
        self::assertSame([], $widget->getValues());
        self::assertSame([], $widget->getColors());
    }

    public function testWithDataAcceptsClosure(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters(['start_date' => '2026-06-01']);

        $widget = LineChart::make('Signups')
            ->withData(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): array {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return ['Week 1' => 50, 'Week 2' => 75];
            });

        self::assertSame([], $widget->getLabels());

        $widget->resolveCallable($em, $filters);

        self::assertSame(['Week 1', 'Week 2'], $widget->getLabels());
        self::assertSame([50, 75], $widget->getValues());
    }

    public function testResolveCallableWithNullFilters(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);

        $widget = LineChart::make('Signups')
            ->withData(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters): array {
                self::assertNull($receivedFilters);

                return ['A' => 5];
            });

        $widget->resolveCallable($em, null);

        self::assertSame(['A'], $widget->getLabels());
    }

    public function testResolveCallableIsNoopWhenDataIsArray(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);

        $widget = LineChart::make('Signups')
            ->withData(['Static' => 42]);

        $widget->resolveCallable($em);

        self::assertSame(['Static'], $widget->getLabels());
        self::assertSame([42], $widget->getValues());
    }

    public function testNewFactoryEmitsDeprecation(): void
    {
        $triggered = false;
        set_error_handler(static function (int $errno, string $errstr) use (&$triggered): bool {
            if ($errno === \E_USER_DEPRECATED && str_contains($errstr, 'LineChart::make()')) {
                $triggered = true;
            }

            return true;
        });

        try {
            LineChart::make('Revenue');
        } finally {
            restore_error_handler();
        }

        self::assertTrue($triggered, 'Expected E_USER_DEPRECATED for LineChart::make()');
    }

    public function testWithDataReturnsSelf(): void
    {
        $widget = LineChart::make('Revenue');

        self::assertSame($widget, $widget->withData([]));
    }

    public function testWithColorsReturnsSelf(): void
    {
        $widget = LineChart::make('Revenue');

        self::assertSame($widget, $widget->withColors([]));
    }
}
