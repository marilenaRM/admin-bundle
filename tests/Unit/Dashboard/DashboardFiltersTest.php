<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;

final class DashboardFiltersTest extends TestCase
{
    /** @return DashboardFilter[] */
    private function makeDefinitions(): array
    {
        return [
            DashboardFilter::make('start_date')->withType('date'),
            DashboardFilter::make('order_status')->withType('select'),
        ];
    }

    public function testFromRequestExtractsKnownKeys(): void
    {
        $dto = DashboardFilters::fromRequest(
            ['df' => ['start_date' => '2024-01-01', 'order_status' => 'delivered']],
            $this->makeDefinitions(),
        );

        $this->assertSame('2024-01-01', $dto->get('start_date'));
        $this->assertSame('delivered', $dto->get('order_status'));
    }

    public function testFromRequestIgnoresUnknownKeys(): void
    {
        $dto = DashboardFilters::fromRequest(
            ['df' => ['start_date' => '2024-01-01', 'unknown' => 'x']],
            $this->makeDefinitions(),
        );

        $this->assertFalse($dto->has('unknown'));
    }

    public function testFromRequestFallsBackToEmptyString(): void
    {
        $defs = [
            DashboardFilter::make('end_date')->withType('date'),
        ];
        $dto = DashboardFilters::fromRequest(['df' => []], $defs);

        $this->assertSame('', $dto->get('end_date'));
        $this->assertFalse($dto->has('end_date'));
    }

    public function testFromRequestWhenDfKeyAbsent(): void
    {
        $dto = DashboardFilters::fromRequest([], $this->makeDefinitions());

        $this->assertSame('', $dto->get('start_date'));
        $this->assertSame('', $dto->get('order_status'));
        $this->assertFalse($dto->has('start_date'));
    }

    public function testDashboardFiltersIsIterable(): void
    {
        $dto = DashboardFilters::fromRequest(
            ['df' => ['start_date' => '2024-03-15', 'order_status' => 'pending']],
            $this->makeDefinitions(),
        );

        $collected = [];
        foreach ($dto as $k => $v) {
            $collected[$k] = $v;
        }

        $this->assertSame('2024-03-15', $collected['start_date']);
        $this->assertSame('pending', $collected['order_status']);
    }

    public function testDashboardFiltersArrayAccess(): void
    {
        $dto = DashboardFilters::fromRequest(
            ['df' => ['start_date' => '2024-06-01', 'order_status' => '']],
            $this->makeDefinitions(),
        );

        $this->assertSame('2024-06-01', $dto['start_date']);
    }
}
