<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\BadgeEntry;

enum BadgeEntryStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}

final class BadgeEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = BadgeEntry::make('status');

        self::assertInstanceOf(BadgeEntry::class, $entry);
        self::assertSame('status', $entry->getName());
    }

    public function testResolveColorFromColorsMap(): void
    {
        $entry = BadgeEntry::make('status')->colors(['active' => 'green', 'inactive' => 'red']);

        self::assertSame('green', $entry->resolveColor('active'));
        self::assertSame('red', $entry->resolveColor('inactive'));
    }

    public function testResolveColorFallsBackToGray(): void
    {
        $entry = BadgeEntry::make('status')->colors(['active' => 'green']);

        self::assertSame('gray', $entry->resolveColor('unknown'));
    }

    public function testResolveColorFromCallback(): void
    {
        $entry = BadgeEntry::make('status')->color(static fn (mixed $state): string => 'blue');

        self::assertSame('blue', $entry->resolveColor('anything'));
    }

    public function testCallbackWithInvalidColorNormalizesToGray(): void
    {
        $entry = BadgeEntry::make('status')->color(static fn (): string => 'javascript');

        self::assertSame('gray', $entry->resolveColor('state'));
    }

    public function testColorsAndColorCannotBeCombined(): void
    {
        $this->expectException(\LogicException::class);
        BadgeEntry::make('status')
            ->colors(['active' => 'green'])
            ->color(static fn (): string => 'red');
    }

    public function testColorAndColorsCannotBeCombined(): void
    {
        $this->expectException(\LogicException::class);
        BadgeEntry::make('status')
            ->color(static fn (): string => 'red')
            ->colors(['active' => 'green']);
    }

    public function testResolveColorWithBackedEnum(): void
    {
        $entry = BadgeEntry::make('status')->colors(['active' => 'green', 'inactive' => 'red']);

        self::assertSame('green', $entry->resolveColor(BadgeEntryStatus::Active));
        self::assertSame('red', $entry->resolveColor(BadgeEntryStatus::Inactive));
    }

    public function testResolveColorWithNullStateFallsBackToGray(): void
    {
        $entry = BadgeEntry::make('status')->colors(['active' => 'green']);

        self::assertSame('gray', $entry->resolveColor(null));
    }

    public function testDefaultLabelGeneration(): void
    {
        self::assertSame('Status', BadgeEntry::make('status')->getLabel());
    }

    public function testLabelOverride(): void
    {
        $entry = BadgeEntry::make('status')->label('Current Status');

        self::assertSame('Current Status', $entry->getLabel());
    }

    public function testEmptyColorsMapAlwaysFallsBackToGray(): void
    {
        $entry = BadgeEntry::make('status')->colors([]);

        self::assertSame('gray', $entry->resolveColor('active'));
    }
}
