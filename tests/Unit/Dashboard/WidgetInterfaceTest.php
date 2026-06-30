<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\BarChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\LineChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\PieChart;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\ResolvableWidgetInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;

final class WidgetInterfaceTest extends TestCase
{
    public function testStatsCardExposesTemplate(): void
    {
        $widget = StatsCard::make('Total')->withValue(42);

        self::assertSame('@LumineAdmin/components/widgets/stats_card.html.twig', $widget->getTemplate());
    }

    public function testBarChartExposesTemplate(): void
    {
        self::assertSame('@LumineAdmin/components/widgets/bar_chart.html.twig', BarChart::make('Orders')->getTemplate());
    }

    public function testLineChartExposesTemplate(): void
    {
        self::assertSame('@LumineAdmin/components/widgets/line_chart.html.twig', LineChart::make('Orders')->getTemplate());
    }

    public function testPieChartExposesTemplate(): void
    {
        self::assertSame('@LumineAdmin/components/widgets/pie_chart.html.twig', PieChart::make('Orders')->getTemplate());
    }

    public function testStatsCardImplementsResolvableWidgetInterface(): void
    {
        $widget = StatsCard::make('Total');

        self::assertInstanceOf(ResolvableWidgetInterface::class, $widget);
        self::assertInstanceOf(WidgetInterface::class, $widget);
    }

    public function testBarChartImplementsResolvableWidgetInterface(): void
    {
        self::assertInstanceOf(ResolvableWidgetInterface::class, BarChart::make('Orders'));
    }

    public function testResolvableWidgetInterfaceResolveIsCalledCorrectly(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $filters = new DashboardFilters(['start_date' => '2026-01-01']);

        $widget = StatsCard::make('Total')
            ->withValue(static function (EntityManagerInterface $receivedEm, ?DashboardFilters $receivedFilters) use ($em, $filters): int {
                self::assertSame($em, $receivedEm);
                self::assertSame($filters, $receivedFilters);

                return 99;
            });

        $widget->resolve($em, $filters);

        self::assertSame(99, $widget->getValue());
    }

    public function testCustomWidgetGetTemplatePointsToApplicationTemplate(): void
    {
        $widget = new class implements WidgetInterface {
            public function getType(): string
            {
                return 'custom_kpi';
            }

            public function getLabel(): string
            {
                return 'My KPI';
            }

            public function getTemplate(): string
            {
                return 'admin/widgets/custom_kpi.html.twig';
            }
        };

        self::assertSame('custom_kpi', $widget->getType());
        self::assertSame('My KPI', $widget->getLabel());
        self::assertSame('admin/widgets/custom_kpi.html.twig', $widget->getTemplate());
    }
}
