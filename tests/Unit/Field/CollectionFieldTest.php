<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\CollectionField;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class CollectionFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(
            CollectionType::class,
            CollectionField::forType('tags', TextType::class)->getFormType(),
        );
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = CollectionField::forType('tags', TextType::class)->getFormOptions();

        self::assertSame(TextType::class, $options['entry_type']);
        self::assertSame([], $options['entry_options']);
        self::assertTrue($options['allow_add']);
        self::assertTrue($options['allow_delete']);
        self::assertFalse($options['by_reference']);
    }

    public function testSetEntryOptions(): void
    {
        $options = CollectionField::forType('tags', TextType::class)
            ->setEntryOptions(['label' => false])
            ->getFormOptions();

        self::assertSame(['label' => false], $options['entry_options']);
    }

    public function testAllowAddCanBeDisabled(): void
    {
        $options = CollectionField::forType('tags', TextType::class)->allowAdd(false)->getFormOptions();

        self::assertFalse($options['allow_add']);
    }

    public function testAllowDeleteCanBeDisabled(): void
    {
        $options = CollectionField::forType('tags', TextType::class)->allowDelete(false)->getFormOptions();

        self::assertFalse($options['allow_delete']);
    }

    public function testGetFormOptionsThrowsWithoutForType(): void
    {
        $this->expectException(\LogicException::class);

        CollectionField::make('tags')->getFormOptions();
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            CollectionField::forType('tags', TextType::class)->renderValue(null),
        );
    }

    public function testRenderValueEmptyCollection(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            CollectionField::forType('tags', TextType::class)->renderValue([]),
        );
    }

    public function testRenderValueScalarCollection(): void
    {
        self::assertSame(
            'foo, bar',
            CollectionField::forType('tags', TextType::class)->renderValue(['foo', 'bar']),
        );
    }

    public function testRenderValueObjectWithToString(): void
    {
        $item1 = new class { public function __toString(): string { return 'Tag A'; } };
        $item2 = new class { public function __toString(): string { return 'Tag B'; } };

        self::assertSame(
            'Tag A, Tag B',
            CollectionField::forType('tags', TextType::class)->renderValue([$item1, $item2]),
        );
    }

    public function testRenderValueEscapesXss(): void
    {
        $item = new class { public function __toString(): string { return '<script>'; } };

        self::assertSame(
            '&lt;script&gt;',
            CollectionField::forType('tags', TextType::class)->renderValue([$item]),
        );
    }

    public function testRenderValueObjectWithoutToStringUsesClassName(): void
    {
        $result = CollectionField::forType('tags', TextType::class)->renderValue([new \stdClass()]);

        self::assertStringContainsString('stdClass', $result);
    }

    public function testRenderValueIterableCollection(): void
    {
        $gen = (static function () { yield 'a'; yield 'b'; })();

        self::assertSame(
            'a, b',
            CollectionField::forType('tags', TextType::class)->renderValue($gen),
        );
    }
}
