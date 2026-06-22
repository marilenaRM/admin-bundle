<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\RepeaterField;
use Sensiolabs\LumineAdminBundle\Form\Type\RepeaterType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class RepeaterFieldTest extends TestCase
{
    public function testGetFormTypeReturnsRepeaterType(): void
    {
        self::assertSame(
            RepeaterType::class,
            RepeaterField::forType('items', TextType::class)->getFormType(),
        );
    }

    public function testGetFormOptionsThrowsWithoutForType(): void
    {
        $this->expectException(\LogicException::class);

        RepeaterField::new('items')->getFormOptions();
    }

    public function testGetFormOptionsDefaults(): void
    {
        $options = RepeaterField::forType('items', TextType::class)->getFormOptions();

        self::assertSame(TextType::class, $options['entry_type']);
        self::assertSame([], $options['entry_options']);
        self::assertTrue($options['allow_add']);
        self::assertTrue($options['allow_delete']);
        self::assertFalse($options['by_reference']);
        self::assertSame([], $options['columns']);
        self::assertFalse($options['allow_reorder']);
        self::assertNull($options['subtotal_field']);
        self::assertFalse($options['show_total']);
    }

    public function testSetEntryOptions(): void
    {
        $options = RepeaterField::forType('items', TextType::class)
            ->setEntryOptions(['label' => false])
            ->getFormOptions();

        self::assertSame(['label' => false], $options['entry_options']);
    }

    public function testAllowAddCanBeDisabled(): void
    {
        $options = RepeaterField::forType('items', TextType::class)->allowAdd(false)->getFormOptions();

        self::assertFalse($options['allow_add']);
    }

    public function testAllowDeleteCanBeDisabled(): void
    {
        $options = RepeaterField::forType('items', TextType::class)->allowDelete(false)->getFormOptions();

        self::assertFalse($options['allow_delete']);
    }

    public function testWithColumns(): void
    {
        $cols = ['product' => 'Product', 'quantity' => 'Qty'];
        $options = RepeaterField::forType('items', TextType::class)->withColumns($cols)->getFormOptions();

        self::assertSame($cols, $options['columns']);
    }

    public function testWithReorder(): void
    {
        $options = RepeaterField::forType('items', TextType::class)->withReorder()->getFormOptions();

        self::assertTrue($options['allow_reorder']);
    }

    public function testWithSubtotal(): void
    {
        $options = RepeaterField::forType('items', TextType::class)->withSubtotal('subtotal')->getFormOptions();

        self::assertSame('subtotal', $options['subtotal_field']);
    }

    public function testWithTotal(): void
    {
        $options = RepeaterField::forType('items', TextType::class)->withTotal()->getFormOptions();

        self::assertTrue($options['show_total']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RepeaterField::forType('items', TextType::class)->renderValue(null),
        );
    }

    public function testRenderValueEmptyArray(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            RepeaterField::forType('items', TextType::class)->renderValue([]),
        );
    }

    public function testRenderValueWithColumnsEscapesXss(): void
    {
        $item = new \stdClass();
        $item->name = '<script>alert(1)</script>';

        $result = RepeaterField::forType('items', TextType::class)
            ->withColumns(['name' => 'Name'])
            ->renderValue([$item]);

        self::assertStringContainsString('&lt;script&gt;', $result);
        self::assertStringNotContainsString('<script>', $result);
    }

    public function testRenderValueWithColumnsRendersTable(): void
    {
        $item = new \stdClass();
        $item->quantity = 2;
        $item->unitPrice = '10.00';

        $result = RepeaterField::forType('items', TextType::class)
            ->withColumns(['quantity' => 'Qty', 'unitPrice' => 'Price'])
            ->renderValue([$item]);

        self::assertStringContainsString('<table>', $result);
        self::assertStringContainsString('<th>', $result);
        self::assertStringContainsString('2', $result);
        self::assertStringContainsString('10.00', $result);
    }

    public function testRenderValueWithoutColumnsUsesStringFallback(): void
    {
        $item = new class {
            public function __toString(): string { return 'Item A'; }
        };

        $result = RepeaterField::forType('items', TextType::class)->renderValue([$item]);

        self::assertStringContainsString('Item A', $result);
    }
}
