<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkActionInterface;

final class BulkActionCollectionTest extends TestCase
{
    public function testMakeEmpty(): void
    {
        $collection = BulkActionCollection::make();

        self::assertCount(0, $collection);
        self::assertTrue($collection->isEmpty());
        self::assertSame([], $collection->all());
    }

    public function testMakeWithActions(): void
    {
        $a = BulkAction::make('approve');
        $b = BulkAction::make('reject');

        $collection = BulkActionCollection::make([$a, $b]);

        self::assertCount(2, $collection);
        self::assertFalse($collection->isEmpty());
    }

    public function testCountable(): void
    {
        $collection = BulkActionCollection::make([BulkAction::make('a'), BulkAction::make('b')]);

        self::assertSame(2, \count($collection));
    }

    public function testIteratorAggregate(): void
    {
        $a = BulkAction::make('approve');
        $b = BulkAction::make('reject');
        $collection = BulkActionCollection::make([$a, $b]);

        $items = [];
        foreach ($collection as $action) {
            $items[] = $action;
        }

        self::assertCount(2, $items);
        foreach ($items as $item) {
            self::assertInstanceOf(BulkActionInterface::class, $item);
        }
    }

    public function testHas(): void
    {
        $collection = BulkActionCollection::make([BulkAction::make('approve')]);

        self::assertTrue($collection->has('approve'));
        self::assertFalse($collection->has('missing'));
    }

    public function testGet(): void
    {
        $action = BulkAction::make('approve');
        $collection = BulkActionCollection::make([$action]);

        self::assertSame($action, $collection->get('approve'));
    }

    public function testGetThrowsOnMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BulkActionCollection::make()->get('missing');
    }
}
