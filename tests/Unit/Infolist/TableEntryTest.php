<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\TableEntry;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;

final class TableEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = TableEntry::make('items');

        self::assertInstanceOf(TableEntry::class, $entry);
        self::assertSame('items', $entry->getName());
    }

    public function testDefaultColumnsIsEmpty(): void
    {
        self::assertSame([], TableEntry::make('items')->getColumns());
    }

    public function testColumnsFluentSetter(): void
    {
        $col1 = TextEntry::make('name');
        $col2 = TextEntry::make('email');
        $entry = TableEntry::make('items')->columns([$col1, $col2]);

        self::assertSame([$col1, $col2], $entry->getColumns());
    }

    public function testRowsFromArray(): void
    {
        $entry = TableEntry::make('items');

        self::assertSame([['name' => 'A'], ['name' => 'B']], $entry->rows([['name' => 'A'], ['name' => 'B']]));
    }

    public function testRowsFromTraversable(): void
    {
        $entry = TableEntry::make('items');
        $data = [['id' => 1], ['id' => 2]];

        self::assertSame($data, $entry->rows(new \ArrayIterator($data)));
    }

    public function testRowsFromNullReturnsEmpty(): void
    {
        self::assertSame([], TableEntry::make('items')->rows(null));
    }

    public function testRowsFromEmptyArrayReturnsEmpty(): void
    {
        self::assertSame([], TableEntry::make('items')->rows([]));
    }

    public function testRowsRejectsScalar(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A table infolist entry state must be an array or Traversable.');
        TableEntry::make('items')->rows('not an array');
    }

    public function testRowsReIndexesArrayKeys(): void
    {
        $entry = TableEntry::make('items');
        $data = [5 => ['name' => 'A'], 10 => ['name' => 'B']];

        $rows = $entry->rows($data);

        self::assertArrayHasKey(0, $rows);
        self::assertArrayHasKey(1, $rows);
        self::assertArrayNotHasKey(5, $rows);
    }

    public function testDefaultLabelGeneration(): void
    {
        self::assertSame('Items', TableEntry::make('items')->getLabel());
    }

    public function testLabelOverride(): void
    {
        $entry = TableEntry::make('items')->label('Order Lines');

        self::assertSame('Order Lines', $entry->getLabel());
    }

    public function testColumnSpanFluentSetter(): void
    {
        $entry = TableEntry::make('items')->columnSpan(4);

        self::assertSame(4, $entry->getColumnSpan());
    }
}
