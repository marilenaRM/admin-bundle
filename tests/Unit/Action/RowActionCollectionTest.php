<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;

final class RowActionCollectionTest extends TestCase
{
    public function testMakeEmpty(): void
    {
        $collection = RowActionCollection::make();

        self::assertCount(0, $collection);
        self::assertTrue($collection->isEmpty());
        self::assertSame([], $collection->all());
    }

    public function testMakeWithActions(): void
    {
        $a = RowAction::make('view');
        $b = RowAction::make('edit');

        $collection = RowActionCollection::make([$a, $b]);

        self::assertCount(2, $collection);
        self::assertFalse($collection->isEmpty());
    }

    public function testCountable(): void
    {
        $collection = RowActionCollection::make([RowAction::make('view'), RowAction::make('edit')]);

        self::assertSame(2, \count($collection));
    }

    public function testIteratorAggregate(): void
    {
        $a = RowAction::make('view');
        $b = RowAction::make('edit');
        $collection = RowActionCollection::make([$a, $b]);

        $items = [];
        foreach ($collection as $action) {
            $items[] = $action;
        }

        self::assertCount(2, $items);
        foreach ($items as $item) {
            self::assertInstanceOf(RowAction::class, $item);
        }
    }

    public function testAdd(): void
    {
        $collection = RowActionCollection::make();
        $collection->add(RowAction::make('view'));

        self::assertCount(1, $collection);
        self::assertFalse($collection->isEmpty());
    }
}
