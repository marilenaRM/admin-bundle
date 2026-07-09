<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use ArrayIterator;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\KeyValueEntry;
use Sensiolabs\LumineAdminBundle\Infolist\RepeatableEntry;
use Sensiolabs\LumineAdminBundle\Infolist\RichTextEntry;
use Sensiolabs\LumineAdminBundle\Infolist\TableEntry;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class StructuredEntryTest extends TestCase
{
    public function testRichTextRemovesExecutableMarkupAndAttributes(): void
    {
        $entry = RichTextEntry::make('content');
        $record = new class {
            public string $content = '<p onclick="evil()">Safe <strong>text</strong></p><script>alert(1)</script>';
        };

        self::assertSame(
            '<p>Safe <strong>text</strong></p>',
            $entry->resolveState($record, PropertyAccess::createPropertyAccessor()),
        );
    }

    public function testRichTextSanitizesMalformedMutationPayloads(): void
    {
        $entry = RichTextEntry::make('content');

        self::assertStringNotContainsString('onerror', $entry->sanitize('<p><svg><style><img src=x onerror=alert(1)></style></svg>Safe</p>'));
        self::assertStringNotContainsString('<script', $entry->sanitize('<p><scr<script>ipt>alert(1)</scr<script>ipt>Safe</p>'));
    }

    public function testKeyValueAcceptsArraysAndTraversables(): void
    {
        $entry = KeyValueEntry::make('metadata');

        self::assertSame(['a' => 1], $entry->pairs(['a' => 1]));
        self::assertSame(['a' => 1], $entry->pairs(new ArrayIterator(['a' => 1])));
    }

    public function testRepeatableKeepsItsSchemaAndNormalizesItems(): void
    {
        $column = TextEntry::make('name');
        $entry = RepeatableEntry::make('items')->schema([$column]);

        self::assertSame([$column], $entry->getSchema());
        self::assertSame([1, 2], $entry->items(new ArrayIterator([1, 2])));
    }

    public function testTableKeepsColumnsAndNormalizesRows(): void
    {
        $column = TextEntry::make('name');
        $entry = TableEntry::make('items')->columns([$column]);

        self::assertSame([$column], $entry->getColumns());
        self::assertSame([['name' => 'A']], $entry->rows([['name' => 'A']]));
    }

    public function testStructuredEntriesRejectScalarState(): void
    {
        $this->expectException(\LogicException::class);
        RepeatableEntry::make('items')->items('not iterable');
    }
}
