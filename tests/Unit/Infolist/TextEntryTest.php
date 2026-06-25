<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class TextEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = TextEntry::make('title');

        self::assertInstanceOf(TextEntry::class, $entry);
        self::assertSame('title', $entry->getName());
    }

    public function testDefaultLabelIsGeneratedFromName(): void
    {
        self::assertSame('Title', TextEntry::make('title')->getLabel());
        self::assertSame('Created At', TextEntry::make('createdAt')->getLabel());
    }

    public function testLabelOverride(): void
    {
        $entry = TextEntry::make('title')->label('Article Title');

        self::assertSame('Article Title', $entry->getLabel());
    }

    public function testPlaceholderDefault(): void
    {
        self::assertSame('—', TextEntry::make('title')->getPlaceholder());
    }

    public function testPlaceholderOverride(): void
    {
        $entry = TextEntry::make('title')->placeholder('N/A');

        self::assertSame('N/A', $entry->getPlaceholder());
    }

    public function testColumnSpanDefault(): void
    {
        self::assertSame(1, TextEntry::make('title')->getColumnSpan());
    }

    public function testColumnSpanFluentSetter(): void
    {
        $entry = TextEntry::make('title')->columnSpan(3);

        self::assertSame(3, $entry->getColumnSpan());
    }

    public function testColumnSpanRejectsInvalidValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextEntry::make('title')->columnSpan(0);
    }

    public function testColumnSpanRejectsValueAboveMax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextEntry::make('title')->columnSpan(5);
    }

    public function testResolvesPropertyFromRecord(): void
    {
        $record = new class {
            public string $title = 'Hello World';
        };

        $entry = TextEntry::make('title');
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertSame('Hello World', $entry->resolveState($record, $accessor));
    }

    public function testResolvesNullValue(): void
    {
        $record = new class {
            public ?string $title = null;
        };

        $entry = TextEntry::make('title');
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertNull($entry->resolveState($record, $accessor));
    }

    public function testResolvesEmptyStringValue(): void
    {
        $record = new class {
            public string $title = '';
        };

        $entry = TextEntry::make('title');
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertSame('', $entry->resolveState($record, $accessor));
    }

    public function testFormatStateUsingCallback(): void
    {
        $record = new class {
            public string $title = 'hello';
        };

        $entry = TextEntry::make('title')->formatStateUsing(static fn (string $state): string => strtoupper($state));
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertSame('HELLO', $entry->resolveState($record, $accessor));
    }

    public function testStateUsingComputedCallback(): void
    {
        $record = new \stdClass();
        $entry = TextEntry::make('computed')->stateUsing(static fn (object $r): string => 'computed-value');
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertSame('computed-value', $entry->resolveState($record, $accessor));
    }

    public function testThrowsLogicExceptionForUnknownProperty(): void
    {
        $entry = TextEntry::make('nonexistent');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Unable to read infolist entry "nonexistent"');
        $entry->resolveState(new \stdClass(), PropertyAccess::createPropertyAccessor());
    }

    public function testEmptyNameIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextEntry::make('  ');
    }
}
