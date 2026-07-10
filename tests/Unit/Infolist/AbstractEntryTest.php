<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\TextEntry;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class AbstractEntryTest extends TestCase
{
    public function testItResolvesAndFormatsAProperty(): void
    {
        $record = new class {
            public function getFirstName(): string
            {
                return 'Ada';
            }
        };

        $entry = TextEntry::make('firstName')
            ->label('Name')
            ->placeholder('Missing')
            ->columnSpan(2)
            ->formatStateUsing(static fn (string $state): string => strtoupper($state));

        self::assertSame('ADA', $entry->resolveState($record, PropertyAccess::createPropertyAccessor()));
        self::assertSame('Name', $entry->getLabel());
        self::assertSame('Missing', $entry->getPlaceholder());
        self::assertSame(2, $entry->getColumnSpan());
    }

    public function testItSupportsComputedState(): void
    {
        $record = new \stdClass();
        $entry = TextEntry::make('computed')->stateUsing(static fn (object $current): string => $current::class);

        self::assertSame(\stdClass::class, $entry->resolveState($record, PropertyAccess::createPropertyAccessor()));
    }

    public function testItFailsClearlyForAnUnknownProperty(): void
    {
        $entry = TextEntry::make('missing');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Unable to read infolist entry "missing"');
        $entry->resolveState(new \stdClass(), PropertyAccess::createPropertyAccessor());
    }

    public function testItGeneratesAReadableDefaultLabel(): void
    {
        self::assertSame('Created At', TextEntry::make('createdAt')->getLabel());
    }

    public function testItRejectsAnInvalidColumnSpan(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TextEntry::make('name')->columnSpan(0);
    }
}
