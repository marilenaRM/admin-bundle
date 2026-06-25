<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\RichTextEntry;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class RichTextEntryTest extends TestCase
{
    public function testMakeCreatesInstance(): void
    {
        $entry = RichTextEntry::make('content');

        self::assertInstanceOf(RichTextEntry::class, $entry);
        self::assertSame('content', $entry->getName());
    }

    public function testSanitizesScriptTags(): void
    {
        $entry = RichTextEntry::make('content');

        $result = $entry->sanitize('<p>Safe</p><script>alert(1)</script>');

        self::assertStringNotContainsString('<script', $result);
        self::assertStringContainsString('<p>Safe</p>', $result);
    }

    public function testSanitizesEventHandlerAttributes(): void
    {
        $entry = RichTextEntry::make('content');

        $result = $entry->sanitize('<p onclick="evil()">Text</p>');

        self::assertStringNotContainsString('onclick', $result);
        self::assertStringContainsString('Text', $result);
    }

    public function testAllowedElementsArePreserved(): void
    {
        $entry = RichTextEntry::make('content');
        $html = '<p>Para</p><strong>Bold</strong><em>Italic</em><ul><li>Item</li></ul><blockquote>Quote</blockquote><code>Code</code>';

        $result = $entry->sanitize($html);

        self::assertStringContainsString('<p>', $result);
        self::assertStringContainsString('<strong>', $result);
        self::assertStringContainsString('<em>', $result);
        self::assertStringContainsString('<ul>', $result);
        self::assertStringContainsString('<li>', $result);
        self::assertStringContainsString('<blockquote>', $result);
        self::assertStringContainsString('<code>', $result);
    }

    public function testResolveStateStripsScripts(): void
    {
        $record = new class {
            public string $content = '<p onclick="evil()">Safe <strong>text</strong></p><script>alert(1)</script>';
        };

        $entry = RichTextEntry::make('content');
        $accessor = PropertyAccess::createPropertyAccessor();

        $result = $entry->resolveState($record, $accessor);

        self::assertSame('<p>Safe <strong>text</strong></p>', $result);
    }

    public function testResolveStateReturnsNullUnchanged(): void
    {
        $record = new class {
            public ?string $content = null;
        };

        $entry = RichTextEntry::make('content');
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertNull($entry->resolveState($record, $accessor));
    }

    public function testResolveStateReturnsEmptyStringUnchanged(): void
    {
        $record = new class {
            public string $content = '';
        };

        $entry = RichTextEntry::make('content');
        $accessor = PropertyAccess::createPropertyAccessor();

        self::assertSame('', $entry->resolveState($record, $accessor));
    }

    public function testResolveStateRejectsNonStringable(): void
    {
        $record = new class {
            /** @var array<mixed> */
            public array $content = ['not', 'a', 'string'];
        };

        $entry = RichTextEntry::make('content');
        $accessor = PropertyAccess::createPropertyAccessor();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A rich text infolist entry state must be stringable.');
        $entry->resolveState($record, $accessor);
    }

    public function testSanitizeHandlesMutationAttackPayload(): void
    {
        $entry = RichTextEntry::make('content');

        $result = $entry->sanitize('<p><svg><style><img src=x onerror=alert(1)></style></svg>Safe</p>');

        self::assertStringNotContainsString('onerror', $result);
    }

    public function testLabelOverride(): void
    {
        $entry = RichTextEntry::make('content')->label('Description');

        self::assertSame('Description', $entry->getLabel());
    }
}
