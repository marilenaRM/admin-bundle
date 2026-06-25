<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\IconEntry;

enum IconEntryStatus: string
{
    case Active = 'active';
}

final class IconEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = IconEntry::make('active');

        self::assertInstanceOf(IconEntry::class, $entry);
        self::assertSame('active', $entry->getName());
    }

    public function testResolveIconFromLiteralString(): void
    {
        $entry = IconEntry::make('active')->icon('check');

        self::assertSame('check', $entry->resolveIcon(true));
    }

    public function testResolveIconFromCallback(): void
    {
        $entry = IconEntry::make('active')->icon(static fn (mixed $state): string => $state ? 'check' : 'x-mark');

        self::assertSame('check', $entry->resolveIcon(true));
        self::assertSame('x-mark', $entry->resolveIcon(false));
    }

    public function testResolveIconFromIconsMap(): void
    {
        $entry = IconEntry::make('type')->icons(['a' => 'star', 'b' => 'document']);

        self::assertSame('star', $entry->resolveIcon('a'));
        self::assertSame('document', $entry->resolveIcon('b'));
    }

    public function testResolveIconReturnsNullForUnknownIcon(): void
    {
        $entry = IconEntry::make('active')->icon('unknown-icon');

        self::assertNull($entry->resolveIcon(true));
    }

    public function testResolveIconRejectsXssPayload(): void
    {
        $entry = IconEntry::make('active')->icon('<svg onload=alert(1)>');

        self::assertNull($entry->resolveIcon(true));
    }

    public function testResolveIconReturnsNullWhenNoIconSet(): void
    {
        $entry = IconEntry::make('active');

        self::assertNull($entry->resolveIcon('missing'));
    }

    public function testResolveColorDefault(): void
    {
        $entry = IconEntry::make('active');

        self::assertSame('gray', $entry->resolveColor('any'));
    }

    public function testResolveColorFromString(): void
    {
        $entry = IconEntry::make('active')->color('green');

        self::assertSame('green', $entry->resolveColor('any'));
    }

    public function testResolveColorFromCallback(): void
    {
        $entry = IconEntry::make('active')->color(static fn (mixed $state): string => $state ? 'blue' : 'red');

        self::assertSame('blue', $entry->resolveColor(true));
        self::assertSame('red', $entry->resolveColor(false));
    }

    public function testResolveColorNormalizesInvalidColor(): void
    {
        $entry = IconEntry::make('active')->color('magenta');

        self::assertSame('gray', $entry->resolveColor('any'));
    }

    public function testResolveIconWithBackedEnum(): void
    {
        $entry = IconEntry::make('status')->icons(['active' => 'check']);

        self::assertSame('check', $entry->resolveIcon(IconEntryStatus::Active));
    }

    public function testDefaultLabelGeneration(): void
    {
        self::assertSame('Active', IconEntry::make('active')->getLabel());
    }

    public function testAllValidIconsAreResolved(): void
    {
        $validIcons = ['check', 'x-mark', 'information-circle', 'exclamation-triangle', 'star', 'eye', 'document', 'photo', 'link'];

        foreach ($validIcons as $icon) {
            $entry = IconEntry::make('field')->icon($icon);
            self::assertSame($icon, $entry->resolveIcon(null), "Icon '{$icon}' should be valid");
        }
    }
}
