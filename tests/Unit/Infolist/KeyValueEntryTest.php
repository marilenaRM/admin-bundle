<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\KeyValueEntry;

final class KeyValueEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = KeyValueEntry::make('metadata');

        self::assertInstanceOf(KeyValueEntry::class, $entry);
        self::assertSame('metadata', $entry->getName());
    }

    public function testPairsFromArray(): void
    {
        $entry = KeyValueEntry::make('metadata');

        self::assertSame(['a' => 1, 'b' => 'two'], $entry->pairs(['a' => 1, 'b' => 'two']));
    }

    public function testPairsFromTraversable(): void
    {
        $entry = KeyValueEntry::make('metadata');

        self::assertSame(['x' => 10], $entry->pairs(new \ArrayIterator(['x' => 10])));
    }

    public function testPairsFromEmptyArray(): void
    {
        $entry = KeyValueEntry::make('metadata');

        self::assertSame([], $entry->pairs([]));
    }

    public function testPairsFromNullReturnsEmpty(): void
    {
        $entry = KeyValueEntry::make('metadata');

        self::assertSame([], $entry->pairs(null));
    }

    public function testPairsRejectsScalar(): void
    {
        $entry = KeyValueEntry::make('metadata');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A key-value infolist entry state must be an array or Traversable.');
        $entry->pairs('not an array');
    }

    public function testPairsRejectsObject(): void
    {
        $entry = KeyValueEntry::make('metadata');

        $this->expectException(\LogicException::class);
        $entry->pairs(new \stdClass());
    }

    public function testDefaultLabelGeneration(): void
    {
        self::assertSame('Metadata', KeyValueEntry::make('metadata')->getLabel());
    }

    public function testLabelOverride(): void
    {
        $entry = KeyValueEntry::make('metadata')->label('Properties');

        self::assertSame('Properties', $entry->getLabel());
    }

    public function testColumnSpanFluentSetter(): void
    {
        $entry = KeyValueEntry::make('metadata')->columnSpan(2);

        self::assertSame(2, $entry->getColumnSpan());
    }
}
