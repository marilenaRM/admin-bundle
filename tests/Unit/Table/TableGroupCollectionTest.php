<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Table;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Table\TableGroup;
use Sensiolabs\LumineAdminBundle\Table\TableGroupCollection;

final class TableGroupCollectionTest extends TestCase
{
    public function testMakeCreatesEmptyCollection(): void
    {
        $col = TableGroupCollection::make();
        $this->assertTrue($col->isEmpty());
        $this->assertSame(0, $col->count());
    }

    public function testMakeWithGroups(): void
    {
        $col = TableGroupCollection::make([
            TableGroup::make('createdAt'),
            TableGroup::make('status'),
        ]);
        $this->assertSame(2, $col->count());
        $this->assertFalse($col->isEmpty());
    }

    public function testAdd(): void
    {
        $col = TableGroupCollection::make();
        $group = TableGroup::make('createdAt');
        $col->add($group);
        $this->assertTrue($col->has('createdAt'));
    }

    public function testAll(): void
    {
        $groupA = TableGroup::make('createdAt');
        $groupB = TableGroup::make('status');
        $col = TableGroupCollection::make([$groupA, $groupB]);
        $all = $col->all();
        $this->assertCount(2, $all);
        $this->assertContainsOnlyInstancesOf(TableGroup::class, $all);
    }

    public function testGet(): void
    {
        $group = TableGroup::make('createdAt');
        $col = TableGroupCollection::make([$group]);
        $this->assertSame('createdAt', $col->get('createdAt')->getField());
    }

    public function testGetThrowsOnMissingKey(): void
    {
        $col = TableGroupCollection::make();
        $this->expectException(\InvalidArgumentException::class);
        $col->get('nonexistent');
    }

    public function testIsEmpty(): void
    {
        $empty = TableGroupCollection::make();
        $this->assertTrue($empty->isEmpty());

        $nonEmpty = TableGroupCollection::make([TableGroup::make('createdAt')]);
        $this->assertFalse($nonEmpty->isEmpty());
    }

    public function testCount(): void
    {
        $col = TableGroupCollection::make([
            TableGroup::make('a'),
            TableGroup::make('b'),
            TableGroup::make('c'),
        ]);
        $this->assertSame(3, $col->count());
    }

    public function testImplementsIteratorAggregate(): void
    {
        $col = TableGroupCollection::make();
        $this->assertInstanceOf(\IteratorAggregate::class, $col);
    }

    public function testForeachYieldsAddedGroups(): void
    {
        $groupA = TableGroup::make('createdAt');
        $groupB = TableGroup::make('status');
        $col = TableGroupCollection::make([$groupA, $groupB]);

        $fields = [];
        foreach ($col as $group) {
            $this->assertInstanceOf(TableGroup::class, $group);
            $fields[] = $group->getField();
        }
        $this->assertSame(['createdAt', 'status'], $fields);
    }

    public function testHasReturnsFalseForMissingField(): void
    {
        $col = TableGroupCollection::make();
        $this->assertFalse($col->has('nope'));
    }
}
