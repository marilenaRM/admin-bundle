<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Table\TableSummary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\NumberType;

final class NumberFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(NumberType::class, NumberField::new('price')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = NumberField::new('price')->setLabel('Prix')->getFormOptions();

        self::assertSame('Prix', $options['label']);
        self::assertFalse($options['required']);
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, NumberField::new('price')->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'null'    => [null, '<span class="text-gray-400">—</span>'],
            'zero'    => [0, '<span class="font-mono">0.00</span>'],
            'integer' => [42, '<span class="font-mono">42.00</span>'],
            'float'   => [42.5, '<span class="font-mono">42.50</span>'],
            'string'  => ['9.99', '<span class="font-mono">9.99</span>'],
        ];
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = NumberField::new('priority')->badge()->renderValue(5);
        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('5.00', $html);
    }

    public function testBadgeWithCallbackColor(): void
    {
        $html = NumberField::new('priority')->badge()->color(fn ($v) => $v > 5 ? 'red' : 'green')->renderValue(8);
        self::assertSame('<span class="badge badge-red">8.00</span>', $html);
    }

    public function testSummaryConfiguration(): void
    {
        $field = NumberField::new('quantity')->summarize(TableSummary::avg());

        self::assertSame('avg', $field->getSummary()?->getOperation());
    }
}
