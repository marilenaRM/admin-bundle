<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\BadgeEntry;
use Sensiolabs\LumineAdminBundle\Infolist\IconEntry;
use Sensiolabs\LumineAdminBundle\Infolist\ImageEntry;
use Sensiolabs\LumineAdminBundle\Infolist\MediaEntry;

final class VisualEntryTest extends TestCase
{
    public function testBadgeColorsAreWhitelisted(): void
    {
        self::assertSame('green', BadgeEntry::make('status')->colors(['active' => 'green'])->resolveColor('active'));
        self::assertSame('gray', BadgeEntry::make('status')->color(static fn (): string => 'javascript')->resolveColor('active'));
    }

    public function testIconNamesAndColorsAreWhitelisted(): void
    {
        $entry = IconEntry::make('active')->icons(['1' => 'check'])->color('green');

        self::assertSame('check', $entry->resolveIcon(true));
        self::assertSame('green', $entry->resolveColor(true));
        self::assertNull(IconEntry::make('active')->icon('<svg onload=alert(1)>')->resolveIcon(true));
    }

    public function testImageRejectsUnsafeUrlsAndValidatesDimensions(): void
    {
        $entry = ImageEntry::make('image')->width(120)->height(80);

        self::assertSame('/uploads/product.png', $entry->resolveUrl('/uploads/product.png', new \stdClass()));
        self::assertSame('https://example.com/product.png', $entry->resolveUrl('https://example.com/product.png', new \stdClass()));
        self::assertNull($entry->resolveUrl('javascript:alert(1)', new \stdClass()));
        self::assertNull($entry->resolveUrl('//example.com/product.png', new \stdClass()));
        self::assertNull($entry->resolveUrl('\\\\example.com/product.png', new \stdClass()));
        self::assertSame(120, $entry->getWidth());
        self::assertSame(80, $entry->getHeight());
    }

    public function testMediaTypeAndUrlAreValidated(): void
    {
        $entry = MediaEntry::make('manual')->type('download');

        self::assertSame('download', $entry->getType());
        self::assertSame('/manual.pdf', $entry->resolveUrl('/manual.pdf', new \stdClass()));
        self::assertNull($entry->resolveUrl('data:text/html,payload', new \stdClass()));

        $this->expectException(\InvalidArgumentException::class);
        $entry->type('iframe');
    }
}
