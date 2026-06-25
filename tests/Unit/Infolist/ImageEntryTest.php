<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\ImageEntry;

final class ImageEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = ImageEntry::make('avatar');

        self::assertInstanceOf(ImageEntry::class, $entry);
        self::assertSame('avatar', $entry->getName());
    }

    public function testDefaultDimensions(): void
    {
        $entry = ImageEntry::make('avatar');

        self::assertSame(96, $entry->getWidth());
        self::assertSame(96, $entry->getHeight());
    }

    public function testWidthAndHeightFluentSetters(): void
    {
        $entry = ImageEntry::make('avatar')->width(200)->height(150);

        self::assertSame(200, $entry->getWidth());
        self::assertSame(150, $entry->getHeight());
    }

    public function testWidthRejectsZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ImageEntry::make('avatar')->width(0);
    }

    public function testHeightRejectsValueAboveMax(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ImageEntry::make('avatar')->height(4097);
    }

    public function testResolveUrlFromRelativePath(): void
    {
        $entry = ImageEntry::make('avatar');
        $record = new \stdClass();

        self::assertSame('/uploads/photo.jpg', $entry->resolveUrl('/uploads/photo.jpg', $record));
    }

    public function testResolveUrlFromHttps(): void
    {
        $entry = ImageEntry::make('avatar');
        $record = new \stdClass();

        self::assertSame('https://cdn.example.com/img.png', $entry->resolveUrl('https://cdn.example.com/img.png', $record));
    }

    public function testResolveUrlRejectsJavascriptScheme(): void
    {
        $entry = ImageEntry::make('avatar');
        $record = new \stdClass();

        self::assertNull($entry->resolveUrl('javascript:alert(1)', $record));
    }

    public function testResolveUrlRejectsDoubleSlash(): void
    {
        $entry = ImageEntry::make('avatar');
        $record = new \stdClass();

        self::assertNull($entry->resolveUrl('//evil.com/img.png', $record));
    }

    public function testResolveUrlWithNullStateReturnsNull(): void
    {
        $entry = ImageEntry::make('avatar');
        $record = new \stdClass();

        self::assertNull($entry->resolveUrl(null, $record));
    }

    public function testResolveUrlUsingCallback(): void
    {
        $entry = ImageEntry::make('avatar')->urlUsing(
            static fn (mixed $state, object $record): string => '/cdn/'.$state,
        );
        $record = new \stdClass();

        self::assertSame('/cdn/photo.jpg', $entry->resolveUrl('photo.jpg', $record));
    }

    public function testResolveAltFromString(): void
    {
        $entry = ImageEntry::make('avatar')->alt('Profile photo');
        $record = new \stdClass();

        self::assertSame('Profile photo', $entry->resolveAlt('photo.jpg', $record));
    }

    public function testResolveAltFromCallback(): void
    {
        $entry = ImageEntry::make('avatar')->alt(static fn (mixed $state, object $record): string => 'alt-'.$state);
        $record = new \stdClass();

        self::assertSame('alt-photo.jpg', $entry->resolveAlt('photo.jpg', $record));
    }

    public function testResolveAltDefaultsToEmptyString(): void
    {
        $entry = ImageEntry::make('avatar');
        $record = new \stdClass();

        self::assertSame('', $entry->resolveAlt('photo.jpg', $record));
    }

    public function testLabelOverride(): void
    {
        $entry = ImageEntry::make('avatar')->label('Profile Picture');

        self::assertSame('Profile Picture', $entry->getLabel());
    }
}
