<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;

final class ModalActionCollectionTest extends TestCase
{
    public function testMakeEmpty(): void
    {
        $collection = ModalActionCollection::make();

        self::assertCount(0, $collection);
        self::assertTrue($collection->isEmpty());
        self::assertSame([], $collection->all());
    }

    public function testMakeWithActions(): void
    {
        $a = ModalAction::make('confirm');
        $b = ModalAction::make('archive');

        $collection = ModalActionCollection::make([$a, $b]);

        self::assertCount(2, $collection);
        self::assertFalse($collection->isEmpty());
    }

    public function testCountable(): void
    {
        $collection = ModalActionCollection::make([ModalAction::make('confirm'), ModalAction::make('archive')]);

        self::assertSame(2, \count($collection));
    }

    public function testIteratorAggregate(): void
    {
        $a = ModalAction::make('confirm');
        $b = ModalAction::make('archive');
        $collection = ModalActionCollection::make([$a, $b]);

        $items = [];
        foreach ($collection as $action) {
            $items[] = $action;
        }

        self::assertCount(2, $items);
        foreach ($items as $item) {
            self::assertInstanceOf(ModalAction::class, $item);
        }
    }

    public function testHas(): void
    {
        $collection = ModalActionCollection::make([ModalAction::make('confirm')]);

        self::assertTrue($collection->has('confirm'));
        self::assertFalse($collection->has('missing'));
    }

    public function testGet(): void
    {
        $action = ModalAction::make('confirm');
        $collection = ModalActionCollection::make([$action]);

        self::assertSame($action, $collection->get('confirm'));
    }

    public function testGetThrowsOnMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ModalActionCollection::make()->get('missing');
    }
}
