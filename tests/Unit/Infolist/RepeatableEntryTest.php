<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\RepeatableEntry;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;

final class RepeatableEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = RepeatableEntry::make('items');

        self::assertInstanceOf(RepeatableEntry::class, $entry);
        self::assertSame('items', $entry->getName());
    }

    public function testDefaultSchemaIsEmpty(): void
    {
        self::assertSame([], RepeatableEntry::make('items')->getSchema());
    }

    public function testSchemaFluentSetter(): void
    {
        $col1 = TextEntry::make('name');
        $col2 = TextEntry::make('value');
        $entry = RepeatableEntry::make('items')->schema([$col1, $col2]);

        self::assertSame([$col1, $col2], $entry->getSchema());
    }

    public function testItemsFromArray(): void
    {
        $entry = RepeatableEntry::make('items');
        $data = [['name' => 'A'], ['name' => 'B']];

        self::assertSame($data, $entry->items($data));
    }

    public function testItemsFromTraversable(): void
    {
        $entry = RepeatableEntry::make('items');
        $data = [1, 2, 3];

        self::assertSame($data, $entry->items(new \ArrayIterator($data)));
    }

    public function testItemsFromNullReturnsEmpty(): void
    {
        self::assertSame([], RepeatableEntry::make('items')->items(null));
    }

    public function testItemsFromEmptyArrayReturnsEmpty(): void
    {
        self::assertSame([], RepeatableEntry::make('items')->items([]));
    }

    public function testItemsRejectsScalar(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A repeatable infolist entry state must be an array or Traversable.');
        RepeatableEntry::make('items')->items('not iterable');
    }

    public function testItemsReIndexesArrayKeys(): void
    {
        $entry = RepeatableEntry::make('items');
        $data = [5 => 'a', 10 => 'b'];

        $items = $entry->items($data);

        self::assertArrayHasKey(0, $items);
        self::assertArrayHasKey(1, $items);
        self::assertArrayNotHasKey(5, $items);
    }

    public function testDefaultLabelGeneration(): void
    {
        self::assertSame('Items', RepeatableEntry::make('items')->getLabel());
    }

    public function testLabelOverride(): void
    {
        $entry = RepeatableEntry::make('items')->label('Related Records');

        self::assertSame('Related Records', $entry->getLabel());
    }

    public function testColumnSpanFluentSetter(): void
    {
        $entry = RepeatableEntry::make('items')->columnSpan(2);

        self::assertSame(2, $entry->getColumnSpan());
    }
}
