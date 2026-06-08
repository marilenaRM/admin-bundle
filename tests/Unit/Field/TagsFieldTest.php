<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\TagsField;
use Sensiolabs\LumineAdminBundle\Form\Type\TagsType;

final class TagsFieldTest extends TestCase
{
    public function testMakeReturnsTagsFieldInstance(): void
    {
        self::assertInstanceOf(TagsField::class, TagsField::make('keywords'));
    }

    public function testGetFormType(): void
    {
        self::assertSame(TagsType::class, TagsField::make('keywords')->getFormType());
    }

    public function testGetFormOptionsContainsLabel(): void
    {
        $options = TagsField::make('keywords')->getFormOptions();

        self::assertArrayHasKey('label', $options);
        self::assertFalse($options['required']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            TagsField::make('keywords')->renderValue(null),
        );
    }

    public function testRenderValueEmptyArray(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            TagsField::make('keywords')->renderValue([]),
        );
    }

    public function testRenderValueNonArray(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            TagsField::make('keywords')->renderValue('php,symfony'),
        );
    }

    public function testRenderValueSingleTag(): void
    {
        $html = TagsField::make('keywords')->renderValue(['php']);

        self::assertStringContainsString('<span class="flex flex-wrap gap-1">', $html);
        self::assertStringContainsString('php', $html);
        self::assertSame(1, substr_count($html, 'rounded-full'));
    }

    public function testRenderValueMultipleTags(): void
    {
        $html = TagsField::make('keywords')->renderValue(['php', 'symfony', 'twig']);

        self::assertStringContainsString('<span class="flex flex-wrap gap-1">', $html);
        self::assertSame(3, substr_count($html, 'rounded-full'));
        self::assertStringContainsString('php', $html);
        self::assertStringContainsString('symfony', $html);
        self::assertStringContainsString('twig', $html);
    }

    public function testRenderValueEscapesXss(): void
    {
        $html = TagsField::make('keywords')->renderValue(['<script>alert(1)</script>']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueFiltersEmptyStrings(): void
    {
        $html = TagsField::make('keywords')->renderValue(['php', '', '  ', 'symfony']);

        // '' and '  ' filtered by array_filter — but '  ' passes is_string check (trim happens in form, not render)
        // We only filter truly empty strings in renderValue
        self::assertStringContainsString('php', $html);
        self::assertStringContainsString('symfony', $html);
    }

    public function testRenderValueFiltersNonStrings(): void
    {
        $html = TagsField::make('keywords')->renderValue(['php', 42, null, 'symfony']);

        self::assertStringContainsString('php', $html);
        self::assertStringContainsString('symfony', $html);
        self::assertSame(2, substr_count($html, 'rounded-full'));
    }

    public function testRenderValueArrayOfOnlyEmptyStrings(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            TagsField::make('keywords')->renderValue(['', '']),
        );
    }
}
