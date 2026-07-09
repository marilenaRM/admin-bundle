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
        self::assertSame(NumberType::class, NumberField::make('price')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = NumberField::make('price')->setLabel('Prix')->getFormOptions();

        self::assertSame('Prix', $options['label']);
        self::assertFalse($options['required']);
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, NumberField::make('price')->renderValue($value));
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
        $html = NumberField::make('priority')->badge()->renderValue(5);
        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('5.00', $html);
    }

    public function testBadgeWithCallbackColor(): void
    {
        $html = NumberField::make('priority')->badge()->color(fn ($v) => $v > 5 ? 'red' : 'green')->renderValue(8);
        self::assertSame('<span class="badge badge-red">8.00</span>', $html);
    }

    public function testSummaryConfiguration(): void
    {
        $field = NumberField::make('quantity')->summarize(TableSummary::avg());

        self::assertSame('avg', $field->getSummary()?->getOperation());
    }

    public function testWithMinAddsAttrToFormOptions(): void
    {
        $options = NumberField::make('price')->withMin(0.0)->getFormOptions();

        self::assertSame(0.0, $options['attr']['min']);
    }

    public function testWithMaxAddsAttrToFormOptions(): void
    {
        $options = NumberField::make('price')->withMax(999.99)->getFormOptions();

        self::assertSame(999.99, $options['attr']['max']);
    }

    public function testWithMinAndWithMaxTogetherAddBothAttrs(): void
    {
        $options = NumberField::make('price')->withMin(1.0)->withMax(100.0)->getFormOptions();

        self::assertSame(1.0, $options['attr']['min']);
        self::assertSame(100.0, $options['attr']['max']);
    }

    public function testSetMinIsDeprecated(): void
    {
        $this->expectUserDeprecationMessage('"Sensiolabs\LumineAdminBundle\Field\NumberField::setMin()" is deprecated, use "withMin()" instead.');

        $field = NumberField::make('price')->setMin(5.0);

        self::assertSame(5.0, $field->getFormOptions()['attr']['min']);
    }
}
