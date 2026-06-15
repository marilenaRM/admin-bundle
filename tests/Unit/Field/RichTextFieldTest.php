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
        self::assertSame(RichTextType::class, RichTextField::new('content')->getFormType());
    }

    public function testDefaultToolbarIsEmpty(): void
    {
        $options = RichTextField::new('content')->getFormOptions();

        self::assertSame([], $options['toolbar']);
    }

    public function testWithToolbar(): void
    {
        $options = RichTextField::new('content')
            ->withToolbar(['bold', 'italic'])
            ->getFormOptions();

        self::assertSame(['bold', 'italic'], $options['toolbar']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::new('content')->renderValue(null),
        );
    }

    public function testRenderValueEmptyString(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::new('content')->renderValue(''),
        );
    }

    public function testRenderValueStripsHtmlTags(): void
    {
        $value = '<p>Hello <strong>world</strong></p>';
        $result = RichTextField::new('content')->renderValue($value);

        self::assertSame('Hello world', $result);
    }

    public function testRenderValueTruncatesAt150(): void
    {
        $longText = str_repeat('a', 200);
        $result = RichTextField::new('content')->renderValue($longText);

        self::assertStringEndsWith('…', $result);
        self::assertSame(mb_strlen($result), 151); // 150 chars + ellipsis
    }

    public function testRenderValueEscapesXss(): void
    {
        $result = RichTextField::new('content')->renderValue('<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $result);
    }

    public function testRenderDetailValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::new('content')->renderDetailValue(null),
        );
    }

    public function testRenderDetailValueEmptyString(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RichTextField::new('content')->renderDetailValue(''),
        );
    }

    public function testRenderDetailValueKeepsSafeStructuralHtml(): void
    {
        $html = '<p>Hello <strong>world</strong></p>';

        self::assertSame($html, RichTextField::new('content')->renderDetailValue($html));
    }

    public function testRenderDetailValueStripsScriptTags(): void
    {
        $result = RichTextField::new('content')->renderDetailValue('<p>ok</p><script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $result);
        self::assertStringContainsString('<p>ok</p>', $result);
    }

    public function testRenderDetailValueStripsEventHandlerAttributes(): void
    {
        $result = RichTextField::new('content')->renderDetailValue('<p onclick="alert(1)">text</p>');

        self::assertStringNotContainsString('onclick', $result);
        self::assertStringContainsString('<p>text</p>', $result);
    }

    public function testRenderDetailValueStripsEventHandlerOnSelfClosingVariant(): void
    {
        $result = RichTextField::new('content')->renderDetailValue('<p/onclick=alert(1)>text</p>');

        self::assertStringNotContainsString('onclick', $result);
    }
}
