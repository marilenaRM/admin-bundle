<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionGroup;
use Sensiolabs\LumineAdminBundle\Action\ActionGroupCollection;

final class ActionGroupCollectionTest extends TestCase
{
    public function testEmpty(): void
    {
        $collection = ActionGroupCollection::make();

        $this->assertTrue($collection->isEmpty());
        $this->assertSame(0, $collection->count());
        $this->assertSame([], $collection->all());
    }

    public function testAddAndCount(): void
    {
        $collection = ActionGroupCollection::make();
        $collection->add(ActionGroup::make('g1'));
        $collection->add(ActionGroup::make('g2'));

        $this->assertFalse($collection->isEmpty());
        $this->assertSame(2, $collection->count());
    }

    public function testSortedByOrderAsc(): void
    {
        $collection = ActionGroupCollection::make();
        $collection->add(ActionGroup::make('c')->setOrder(30));
        $collection->add(ActionGroup::make('a')->setOrder(10));
        $collection->add(ActionGroup::make('b')->setOrder(20));

        $all = $collection->all();
        $this->assertCount(3, $all);
        $this->assertSame(10, $all[0]->getOrder());
        $this->assertSame(20, $all[1]->getOrder());
        $this->assertSame(30, $all[2]->getOrder());

        $orders = [];
        foreach ($collection as $group) {
            $orders[] = $group->getOrder();
        }
        $this->assertSame([10, 20, 30], $orders);
    }

    public function testCountableInterface(): void
    {
        $collection = ActionGroupCollection::make();
        $collection->add(ActionGroup::make('g1'));
        $collection->add(ActionGroup::make('g2'));
        $collection->add(ActionGroup::make('g3'));

        $this->assertSame(3, \count($collection));
    }

    public function testMakeWithArray(): void
    {
        $g1 = ActionGroup::make('g1');
        $g2 = ActionGroup::make('g2');
        $collection = ActionGroupCollection::make([$g1, $g2]);

        $this->assertSame(2, $collection->count());
    }

    public function testIteratorAggregate(): void
    {
        $collection = ActionGroupCollection::make();
        $collection->add(ActionGroup::make('g1'));
        $collection->add(ActionGroup::make('g2'));

        $items = [];
        foreach ($collection as $group) {
            $items[] = $group;
        }

        $this->assertCount(2, $items);
        foreach ($items as $item) {
            $this->assertInstanceOf(ActionGroup::class, $item);
        }
    }
}
