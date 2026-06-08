<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\SlugField;
use Sensiolabs\LumineAdminBundle\Form\Type\SlugType;

final class SlugFieldTest extends TestCase
{
    public function testMakeReturnsSlugFieldInstance(): void
    {
        self::assertInstanceOf(SlugField::class, SlugField::make('slug'));
    }

    public function testGetFormTypeIsSlugType(): void
    {
        self::assertSame(SlugType::class, SlugField::make('slug')->getFormType());
    }

    public function testGeneratedFromSetsSourceField(): void
    {
        $options = SlugField::make('slug')->generatedFrom('title')->getFormOptions();

        self::assertSame('title', $options['source_field']);
    }

    public function testDefaultSourceFieldIsEmpty(): void
    {
        $options = SlugField::make('slug')->getFormOptions();

        self::assertSame('', $options['source_field']);
    }

    public function testEmptyDataIsEmptyString(): void
    {
        $options = SlugField::make('slug')->getFormOptions();

        self::assertSame('', $options['empty_data']);
    }

    public function testRequiredIsFalse(): void
    {
        $options = SlugField::make('slug')->getFormOptions();

        self::assertFalse($options['required']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame('<span class="text-gray-400">—</span>', SlugField::make('slug')->renderValue(null));
    }

    public function testRenderValueEmptyString(): void
    {
        self::assertSame('<span class="text-gray-400">—</span>', SlugField::make('slug')->renderValue(''));
    }

    public function testRenderValueNormalSlug(): void
    {
        $html = SlugField::make('slug')->renderValue('mon-beau-slug');

        self::assertStringContainsString('<code', $html);
        self::assertStringContainsString('mon-beau-slug', $html);
    }

    public function testRenderValueXssEscaping(): void
    {
        $html = SlugField::make('slug')->renderValue('<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueInt(): void
    {
        $html = SlugField::make('slug')->renderValue(42);

        self::assertStringContainsString('42', $html);
    }

    public function testFluentInterface(): void
    {
        $field = SlugField::make('slug');
        $result = $field->generatedFrom('name');

        self::assertSame($field, $result);
    }
}
