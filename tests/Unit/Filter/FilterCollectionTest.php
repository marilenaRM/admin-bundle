<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\Filter\AbstractFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;

final class FilterCollectionTest extends TestCase
{
    public function testMakeEmpty(): void
    {
        $collection = FilterCollection::make();

        self::assertCount(0, $collection);
        self::assertSame([], $collection->all());
    }

    public function testMakeWithFilters(): void
    {
        $a = $this->stubFilter('name');
        $b = $this->stubFilter('status');

        $collection = FilterCollection::make([$a, $b]);

        self::assertCount(2, $collection);
    }

    public function testHas(): void
    {
        $collection = FilterCollection::make([$this->stubFilter('name')]);

        self::assertTrue($collection->has('name'));
        self::assertFalse($collection->has('missing'));
    }

    public function testGet(): void
    {
        $filter = $this->stubFilter('name');
        $collection = FilterCollection::make([$filter]);

        self::assertSame($filter, $collection->get('name'));
    }

    public function testGetThrowsOnMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        FilterCollection::make()->get('missing');
    }

    public function testAll(): void
    {
        $a = $this->stubFilter('name');
        $b = $this->stubFilter('status');
        $collection = FilterCollection::make([$a, $b]);

        self::assertSame([$a, $b], $collection->all());
    }

    public function testAdd(): void
    {
        $collection = FilterCollection::make();
        $filter = $this->stubFilter('name');
        $collection->add($filter);

        self::assertCount(1, $collection);
        self::assertTrue($collection->has('name'));
    }

    public function testIteratorAggregate(): void
    {
        $a = $this->stubFilter('name');
        $b = $this->stubFilter('status');
        $collection = FilterCollection::make([$a, $b]);

        $items = [];
        foreach ($collection as $filter) {
            $items[] = $filter;
        }

        self::assertCount(2, $items);
        self::assertSame([$a, $b], $items);
    }

    public function testIteratorAggregateInterface(): void
    {
        $collection = FilterCollection::make();

        self::assertInstanceOf(\IteratorAggregate::class, $collection);
    }

    private function stubFilter(string $name): AbstractFilter
    {
        return new class ($name) extends AbstractFilter {
            public function apply(DataQueryInterface $query, mixed $value): void {}
        };
    }
}
