<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ActionInterface;

final class ActionCollectionTest extends TestCase
{
    public function testMakeEmpty(): void
    {
        $collection = ActionCollection::make();

        self::assertCount(0, $collection);
        self::assertSame([], $collection->all());
    }

    public function testMakeWithActions(): void
    {
        $a = CreateAction::make();
        $b = EditAction::make();

        $collection = ActionCollection::make([$a, $b]);

        self::assertCount(2, $collection);
    }

    public function testCountable(): void
    {
        $collection = ActionCollection::make([CreateAction::make(), EditAction::make()]);

        self::assertSame(2, \count($collection));
    }

    public function testIteratorAggregate(): void
    {
        $a = CreateAction::make();
        $b = EditAction::make();
        $collection = ActionCollection::make([$a, $b]);

        $items = [];
        foreach ($collection as $action) {
            $items[] = $action;
        }

        self::assertCount(2, $items);
        foreach ($items as $item) {
            self::assertInstanceOf(ActionInterface::class, $item);
        }
    }

    public function testHas(): void
    {
        $collection = ActionCollection::make([CreateAction::make()]);

        self::assertTrue($collection->has('create'));
        self::assertFalse($collection->has('missing'));
    }

    public function testGet(): void
    {
        $action = CreateAction::make();
        $collection = ActionCollection::make([$action]);

        self::assertSame($action, $collection->get('create'));
    }

    public function testGetThrowsOnMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ActionCollection::make()->get('missing');
    }

    public function testAdd(): void
    {
        $collection = ActionCollection::make();
        $collection->add(CreateAction::make());

        self::assertCount(1, $collection);
        self::assertTrue($collection->has('create'));
    }
}
