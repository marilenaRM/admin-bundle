<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\RichTextField;
use Sensiolabs\LumineAdminBundle\Form\Type\RichTextType;

final class RichTextFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(RichTextType::class, RichTextField::make('content')->getFormType());
    }

    public function testDefaultToolbarIsEmpty(): void
    {
        $options = RichTextField::make('content')->getFormOptions();

        self::assertSame([], $options['toolbar']);
    }

    public function testWithToolbar(): void
    {
        $options = RichTextField::make('content')
            ->withToolbar(['bold', 'italic'])
            ->getFormOptions();

        self::assertSame(['bold', 'italic'], $options['toolbar']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::make('content')->renderValue(null),
        );
    }

    public function testRenderValueEmptyString(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::make('content')->renderValue(''),
        );
    }

    public function testRenderValueStripsHtmlTags(): void
    {
        $value = '<p>Hello <strong>world</strong></p>';
        $result = RichTextField::make('content')->renderValue($value);

        self::assertSame('Hello world', $result);
    }

    public function testRenderValueTruncatesAt150(): void
    {
        $longText = str_repeat('a', 200);
        $result = RichTextField::make('content')->renderValue($longText);

        self::assertStringEndsWith('…', $result);
        self::assertSame(mb_strlen($result), 151); // 150 chars + ellipsis
    }

    public function testRenderValueEscapesXss(): void
    {
        $result = RichTextField::make('content')->renderValue('<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $result);
    }

    public function testRenderDetailValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::make('content')->renderDetailValue(null),
        );
    }

    public function testRenderDetailValueEmptyString(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::make('content')->renderDetailValue(''),
        );
    }

    public function testRenderDetailValueKeepsSafeStructuralHtml(): void
    {
        $html = '<p>Hello <strong>world</strong></p>';

        self::assertSame($html, RichTextField::make('content')->renderDetailValue($html));
    }

    public function testRenderDetailValueStripsScriptTags(): void
    {
        $result = RichTextField::make('content')->renderDetailValue('<p>ok</p><script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $result);
        self::assertStringContainsString('<p>ok</p>', $result);
    }

    public function testRenderDetailValueStripsEventHandlerAttributes(): void
    {
        $result = RichTextField::make('content')->renderDetailValue('<p onclick="alert(1)">text</p>');

        self::assertStringNotContainsString('onclick', $result);
        self::assertStringContainsString('<p>text</p>', $result);
    }

    public function testRenderDetailValueStripsEventHandlerOnSelfClosingVariant(): void
    {
        $result = RichTextField::make('content')->renderDetailValue('<p/onclick=alert(1)>text</p>');

        self::assertStringNotContainsString('onclick', $result);
    }
}
