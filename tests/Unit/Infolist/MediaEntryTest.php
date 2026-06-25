<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\MediaEntry;

final class MediaEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = MediaEntry::make('file');

        self::assertInstanceOf(MediaEntry::class, $entry);
        self::assertSame('file', $entry->getName());
    }

    public function testDefaultTypeIsDownload(): void
    {
        self::assertSame('download', MediaEntry::make('file')->getType());
    }

    public function testTypeFluentSetter(): void
    {
        $entry = MediaEntry::make('file')->type('image');

        self::assertSame('image', $entry->getType());
    }

    public function testAllValidTypesAreAccepted(): void
    {
        foreach (['image', 'audio', 'video', 'download'] as $type) {
            $entry = MediaEntry::make('file')->type($type);
            self::assertSame($type, $entry->getType(), "Type '{$type}' should be valid");
        }
    }

    public function testInvalidTypeThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported infolist media type "iframe"');
        MediaEntry::make('file')->type('iframe');
    }

    public function testResolveUrlFromRelativePath(): void
    {
        $entry = MediaEntry::make('manual')->type('download');
        $record = new \stdClass();

        self::assertSame('/files/manual.pdf', $entry->resolveUrl('/files/manual.pdf', $record));
    }

    public function testResolveUrlFromHttps(): void
    {
        $entry = MediaEntry::make('video')->type('video');
        $record = new \stdClass();

        self::assertSame('https://cdn.example.com/video.mp4', $entry->resolveUrl('https://cdn.example.com/video.mp4', $record));
    }

    public function testResolveUrlRejectsDataScheme(): void
    {
        $entry = MediaEntry::make('file');
        $record = new \stdClass();

        self::assertNull($entry->resolveUrl('data:text/html,payload', $record));
    }

    public function testResolveUrlRejectsJavascriptScheme(): void
    {
        $entry = MediaEntry::make('file');
        $record = new \stdClass();

        self::assertNull($entry->resolveUrl('javascript:alert(1)', $record));
    }

    public function testResolveUrlWithNullStateReturnsNull(): void
    {
        $entry = MediaEntry::make('file');
        $record = new \stdClass();

        self::assertNull($entry->resolveUrl(null, $record));
    }

    public function testResolveUrlUsingCallback(): void
    {
        $entry = MediaEntry::make('file')->urlUsing(
            static fn (mixed $state, object $record): string => '/cdn/'.$state,
        );
        $record = new \stdClass();

        self::assertSame('/cdn/manual.pdf', $entry->resolveUrl('manual.pdf', $record));
    }

    public function testLabelOverride(): void
    {
        $entry = MediaEntry::make('file')->label('Attachment');

        self::assertSame('Attachment', $entry->getLabel());
    }
}
