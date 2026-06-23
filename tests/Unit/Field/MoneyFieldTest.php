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
        self::assertSame(MoneyType::class, MoneyField::make('price')->getFormType());
    }

    public function testDefaultCurrencyIsEur(): void
    {
        $field = MoneyField::make('price');

        self::assertSame('EUR', $field->getCurrency());
        self::assertSame('EUR', $field->getFormOptions()['currency']);
    }

    public function testSetCurrency(): void
    {
        $field = MoneyField::make('price')->setCurrency('usd');

        self::assertSame('USD', $field->getCurrency());
        self::assertSame('USD', $field->getFormOptions()['currency']);
    }

    public function testGetFormOptions(): void
    {
        $options = MoneyField::make('price')->setLabel('Prix')->getFormOptions();

        self::assertSame('Prix', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('EUR', $options['currency']);
        self::assertArrayNotHasKey('input', $options);
    }

    public function testWithLocaleStoresLocale(): void
    {
        $field = MoneyField::make('price')->withLocale('fr_FR');

        self::assertSame('fr_FR', $field->getLocale());
    }

    public function testWithLocaleDefaultIsNull(): void
    {
        self::assertNull(MoneyField::make('price')->getLocale());
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $currency, string $locale, string $expected): void
    {
        self::assertSame(
            $expected,
            MoneyField::make('price')->setCurrency($currency)->withLocale($locale)->renderValue($value),
        );
    }

    public static function renderValueProvider(): array
    {
        return [
            'null' => [null, 'EUR', 'en', '<span class="text-gray-400">—</span>'],
            'integer EUR fr' => [1299, 'EUR', 'fr', '<span class="font-mono">1&nbsp;299,00&nbsp;€</span>'],
            'float EUR fr' => [49.9, 'EUR', 'fr', '<span class="font-mono">49,90&nbsp;€</span>'],
            'integer EUR en' => [1299, 'EUR', 'en', '<span class="font-mono">1,299.00&nbsp;€</span>'],
            'float EUR en' => [49.9, 'EUR', 'en', '<span class="font-mono">49.90&nbsp;€</span>'],
            'integer EUR de' => [1299, 'EUR', 'de', '<span class="font-mono">1.299,00&nbsp;€</span>'],
            'USD en symbol' => [9.99, 'USD', 'en', '<span class="font-mono">9.99&nbsp;$</span>'],
            'GBP en symbol' => [9.99, 'GBP', 'en', '<span class="font-mono">9.99&nbsp;£</span>'],
            'unknown currency code en' => [9.99, 'JPY', 'en', '<span class="font-mono">9.99&nbsp;JPY</span>'],
            'string value fr' => ['1299.99', 'EUR', 'fr', '<span class="font-mono">1&nbsp;299,99&nbsp;€</span>'],
            'USD fr symbol' => [9.99, 'USD', 'fr', '<span class="font-mono">9,99&nbsp;$</span>'],
        ];
    }

    public function testWithDecimalAndThousandsSeparatorOverride(): void
    {
        $field = MoneyField::make('price')
            ->setCurrency('EUR')
            ->withDecimalSeparator(',')
            ->withThousandsSeparator(' ');

        self::assertSame('<span class="font-mono">1&nbsp;299,00&nbsp;€</span>', $field->renderValue(1299));
    }

    public function testWithLocaleEnUsFormatsDotDecimalCommaThousands(): void
    {
        $field = MoneyField::make('price')->setCurrency('EUR')->withLocale('en_US');

        self::assertSame('<span class="font-mono">1,299.00&nbsp;€</span>', $field->renderValue(1299));
    }

    public function testWithLocaleFrFrFormatsCommaDecimalNarrowSpaceThousands(): void
    {
        $field = MoneyField::make('price')->setCurrency('EUR')->withLocale('fr_FR');

        self::assertSame('<span class="font-mono">1&nbsp;299,00&nbsp;€</span>', $field->renderValue(1299));
    }

    public function testWithLocaleDeDEFormatsCommaDecimalDotThousands(): void
    {
        $field = MoneyField::make('price')->setCurrency('EUR')->withLocale('de_DE');

        self::assertSame('<span class="font-mono">1.299,00&nbsp;€</span>', $field->renderValue(1299));
    }

    public function testRenderValueNullReturnsPlaceholder(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            MoneyField::make('price')->withLocale('en')->renderValue(null),
        );
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = MoneyField::make('price')->withLocale('fr')->badge()->renderValue(49.9);

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('49,90', $html);
        self::assertStringContainsString('€', $html);
    }

    public function testSumSummaryIsTheDefault(): void
    {
        $field = MoneyField::make('total')->summarize();

        self::assertSame('sum', $field->getSummary()?->getOperation());
    }

    public function testLocaleAwareDefaultUsesPHPDefaultLocale(): void
    {
        $original = \Locale::getDefault();
        try {
            \Locale::setDefault('fr_FR');
            $field = MoneyField::make('price')->setCurrency('EUR');
            // No withLocale() — should pick up fr_FR from PHP default
            self::assertSame('<span class="font-mono">1&nbsp;299,00&nbsp;€</span>', $field->renderValue(1299));
        } finally {
            \Locale::setDefault($original);
        }
    }
}
