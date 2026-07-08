<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\CurrencyField;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class CurrencyFieldTest extends TestCase
{
    private CurrencyField $field;

    protected function setUp(): void
    {
        $this->field = CurrencyField::make('currency')->withLocale('en');
    }

    public function testGetFormType(): void
    {
        self::assertSame(ChoiceType::class, $this->field->getFormType());
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, $this->field->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'null' => [null, '<span class="text-gray-400">—</span>'],
            'empty string' => ['', '<span class="text-gray-400">—</span>'],
            'known value returns localized name by default' => ['EUR', 'Euro'],
            'invalid code falls back to raw escaped value' => ['XXX', 'XXX'],
            'malformed code falls back to raw escaped value' => ['NOTACODE', 'NOTACODE'],
        ];
    }

    public function testRenderValueEscapesXssOnFallback(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $this->field->renderValue('<script>alert(1)</script>'),
        );
    }

    public function testDisplayFormatCodeReturnsIsoCode(): void
    {
        $field = CurrencyField::make('currency')->withLocale('en')->withDisplayFormat('code');

        self::assertSame('code', $field->getDisplayFormat());
        self::assertSame('EUR', $field->renderValue('EUR'));
    }

    public function testDisplayFormatNameReturnsLocalizedNameByDefault(): void
    {
        self::assertSame('name', $this->field->getDisplayFormat());
        self::assertSame('Euro', $this->field->renderValue('EUR'));
    }

    public function testDisplayFormatSymbolReturnsSymbol(): void
    {
        $field = CurrencyField::make('currency')->withLocale('en')->withDisplayFormat('symbol');

        self::assertSame('symbol', $field->getDisplayFormat());
        self::assertSame('€', $field->renderValue('EUR'));
    }

    public function testWithDisplayFormatInvalidValueThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        CurrencyField::make('currency')->withDisplayFormat('invalid');
    }

    public function testBadgeRendersSpan(): void
    {
        $html = $this->field->badge()->renderValue('EUR');

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('Euro', $html);
    }
}
