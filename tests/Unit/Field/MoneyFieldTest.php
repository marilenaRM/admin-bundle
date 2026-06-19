<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;

final class MoneyFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(MoneyType::class, MoneyField::new('price')->getFormType());
    }

    public function testDefaultCurrencyIsEur(): void
    {
        $field = MoneyField::new('price');

        self::assertSame('EUR', $field->getCurrency());
        self::assertSame('EUR', $field->getFormOptions()['currency']);
    }

    public function testSetCurrency(): void
    {
        $field = MoneyField::new('price')->setCurrency('usd');

        self::assertSame('USD', $field->getCurrency());
        self::assertSame('USD', $field->getFormOptions()['currency']);
    }

    public function testGetFormOptions(): void
    {
        $options = MoneyField::new('price')->setLabel('Prix')->getFormOptions();

        self::assertSame('Prix', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('EUR', $options['currency']);
        self::assertArrayNotHasKey('input', $options);
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $currency, string $expected): void
    {
        self::assertSame($expected, MoneyField::new('price')->setCurrency($currency)->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'null' => [null, 'EUR', '<span class="text-gray-400">—</span>'],
            'integer EUR' => [1299, 'EUR', '<span class="font-mono">1&nbsp;299,00&nbsp;€</span>'],
            'float EUR' => [49.9, 'EUR', '<span class="font-mono">49,90&nbsp;€</span>'],
            'USD symbol' => [9.99, 'USD', '<span class="font-mono">9,99&nbsp;$</span>'],
            'GBP symbol' => [9.99, 'GBP', '<span class="font-mono">9,99&nbsp;£</span>'],
            'unknown currency code' => [9.99, 'JPY', '<span class="font-mono">9,99&nbsp;JPY</span>'],
            'string value' => ['1299.99', 'EUR', '<span class="font-mono">1&nbsp;299,99&nbsp;€</span>'],
        ];
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = MoneyField::new('price')->badge()->renderValue(49.9);

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('49,90', $html);
        self::assertStringContainsString('€', $html);
    }

    public function testSumSummaryIsTheDefault(): void
    {
        $field = MoneyField::new('total')->summarize();

        self::assertSame('sum', $field->getSummary()?->getOperation());
    }
}
