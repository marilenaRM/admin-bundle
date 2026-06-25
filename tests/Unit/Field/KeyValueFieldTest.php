<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\KeyValueField;
use Sensiolabs\LumineAdminBundle\Form\Type\KeyValueType;

final class KeyValueFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(KeyValueType::class, KeyValueField::make('meta')->getFormType());
    }

    public function testDefaultRowsIsReflectedInFormOptions(): void
    {
        $options = KeyValueField::make('meta')->getFormOptions();

        self::assertSame(6, $options['attr']['rows']);
    }

    public function testSetRowsOverridesDefault(): void
    {
        $field = KeyValueField::make('meta')->setRows(10);

        self::assertSame(10, $field->getFormOptions()['attr']['rows']);
    }

    public function testFormOptionsContainFontMonoClass(): void
    {
        $options = KeyValueField::make('meta')->getFormOptions();

        self::assertStringContainsString('font-mono', $options['attr']['class']);
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        $html = KeyValueField::make('meta')->renderValue(null);

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueReturnsPlaceholderForEmptyArray(): void
    {
        $html = KeyValueField::make('meta')->renderValue([]);

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueReturnsPlaceholderForNonArray(): void
    {
        $html = KeyValueField::make('meta')->renderValue('not an array');

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueRendersKeyValuePairs(): void
    {
        $html = KeyValueField::make('meta')->renderValue(['foo' => 'bar', 'baz' => 'qux']);

        self::assertStringContainsString('foo', $html);
        self::assertStringContainsString('bar', $html);
        self::assertStringContainsString('baz', $html);
        self::assertStringContainsString('qux', $html);
        self::assertStringContainsString('<table', $html);
        self::assertStringContainsString('<tr>', $html);
    }

    public function testRenderValueEscapesHtmlInKeys(): void
    {
        $html = KeyValueField::make('meta')->renderValue(['<script>' => 'value']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderValueEscapesHtmlInValues(): void
    {
        $html = KeyValueField::make('meta')->renderValue(['key' => '<b>bold</b>']);

        self::assertStringNotContainsString('<b>', $html);
        self::assertStringContainsString('&lt;b&gt;', $html);
    }

    public function testRenderValueEncodesNestedArrayValueAsJson(): void
    {
        $html = KeyValueField::make('meta')->renderValue(['nested' => ['a' => 1]]);

        self::assertStringContainsString('nested', $html);
        self::assertStringContainsString('&quot;a&quot;', $html);
    }

    public function testSetRowsReturnsSameInstance(): void
    {
        $field = KeyValueField::make('meta');

        self::assertSame($field, $field->setRows(3));
    }
}
