<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Dashboard;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;

final class DashboardFilterTest extends TestCase
{
    public function testNewSetsName(): void
    {
        $filter = DashboardFilter::make('start_date');
        $this->assertSame('start_date', $filter->getName());
    }

    public function testDefaultType(): void
    {
        $filter = DashboardFilter::make('x');
        $this->assertSame('date', $filter->getType());
    }

    public function testDefaultLabel(): void
    {
        $filter = DashboardFilter::make('start_date');
        $this->assertSame('', $filter->getLabel());
    }

    public function testWithLabel(): void
    {
        $filter = DashboardFilter::make('start_date')->withLabel('Foo');
        $this->assertSame('Foo', $filter->getLabel());
    }

    public function testWithType(): void
    {
        $filter = DashboardFilter::make('x')->withType('select');
        $this->assertSame('select', $filter->getType());
    }

    public function testWithOptions(): void
    {
        $filter = DashboardFilter::make('x')->withOptions(['a' => 'A']);
        $this->assertSame(['a' => 'A'], $filter->getOptions());
    }

    public function testWithOptionsClassString(): void
    {
        $classString = 'SomeEnum::class string';
        $filter = DashboardFilter::make('x')->withOptions($classString);
        $this->assertSame($classString, $filter->getOptions());
    }

    public function testWithPlaceholder(): void
    {
        $filter = DashboardFilter::make('x')->withPlaceholder('YYYY-MM-DD');
        $this->assertSame('YYYY-MM-DD', $filter->getPlaceholder());
    }
}
