<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\ArrayField;
use Sensiolabs\LumineAdminBundle\Form\Type\RepeaterType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class ArrayFieldTest extends TestCase
{
    public function testGetFormTypeReturnsRepeaterType(): void
    {
        self::assertSame(RepeaterType::class, ArrayField::make('tags')->getFormType());
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = ArrayField::make('tags')->getFormOptions();

        self::assertSame(TextType::class, $options['entry_type']);
        self::assertSame(['label' => false], $options['entry_options']);
        self::assertTrue($options['allow_add']);
        self::assertTrue($options['allow_delete']);
        self::assertFalse($options['by_reference']);
        self::assertSame([], $options['columns']);
        self::assertFalse($options['allow_reorder']);
        self::assertNull($options['subtotal_field']);
        self::assertFalse($options['show_total']);
    }

    public function testAllowAddCanBeDisabled(): void
    {
        $options = ArrayField::make('tags')->allowAdd(false)->getFormOptions();

        self::assertFalse($options['allow_add']);
    }

    public function testAllowDeleteCanBeDisabled(): void
    {
        $options = ArrayField::make('tags')->allowDelete(false)->getFormOptions();

        self::assertFalse($options['allow_delete']);
    }

    public function testWithTruncateAtReturnsSameInstance(): void
    {
        $field = ArrayField::make('tags');

        self::assertSame($field, $field->withTruncateAt(3));
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            ArrayField::make('tags')->renderValue(null),
        );
    }

    public function testRenderValueEmptyArray(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            ArrayField::make('tags')->renderValue([]),
        );
    }

    public function testRenderValueNonArray(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            ArrayField::make('tags')->renderValue('php'),
        );
    }

    public function testRenderValueArrayOfOnlyEmptyStrings(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            ArrayField::make('tags')->renderValue(['', '']),
        );
    }

    public function testRenderValueRendersBadgesForEachItem(): void
    {
        $html = ArrayField::make('tags')->renderValue(['php', 'symfony']);

        self::assertStringContainsString('flex flex-wrap gap-1', $html);
        self::assertSame(2, substr_count($html, 'rounded-full'));
        self::assertStringContainsString('php', $html);
        self::assertStringContainsString('symfony', $html);
    }

    public function testRenderValueEscapesXss(): void
    {
        $html = ArrayField::make('tags')->renderValue(['<script>alert(1)</script>']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueFiltersNonScalarValues(): void
    {
        $html = ArrayField::make('tags')->renderValue(['php', ['nested'], 'symfony']);

        self::assertStringContainsString('php', $html);
        self::assertStringContainsString('symfony', $html);
        self::assertSame(2, substr_count($html, 'rounded-full'));
    }

    public function testRenderValueTruncatesBeyondDefaultLimit(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

        $html = ArrayField::make('tags')->renderValue($items);

        // 6 visible badges + 1 "+2" overflow badge
        self::assertSame(7, substr_count($html, 'rounded-full'));
        self::assertStringContainsString('+2', $html);
        self::assertStringNotContainsString('>g<', $html);
        self::assertStringNotContainsString('>h<', $html);
    }

    public function testRenderValueRespectsCustomTruncateAt(): void
    {
        $html = ArrayField::make('tags')
            ->withTruncateAt(2)
            ->renderValue(['a', 'b', 'c']);

        self::assertSame(3, substr_count($html, 'rounded-full'));
        self::assertStringContainsString('+1', $html);
    }

    public function testWithTruncateAtZeroDisablesTruncation(): void
    {
        $items = array_map(static fn (int $i): string => 'item' . $i, range(1, 10));

        $html = ArrayField::make('tags')->withTruncateAt(0)->renderValue($items);

        self::assertSame(10, substr_count($html, 'rounded-full'));
        self::assertStringNotContainsString('+', $html);
    }

    public function testRenderValueDoesNotTruncateWhenUnderLimit(): void
    {
        $html = ArrayField::make('tags')->renderValue(['a', 'b', 'c']);

        self::assertSame(3, substr_count($html, 'rounded-full'));
        self::assertStringNotContainsString('+', $html);
    }
}
