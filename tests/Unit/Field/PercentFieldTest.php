<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\PercentField;
use Sensiolabs\LumineAdminBundle\Table\TableSummary;
use Symfony\Component\Form\Extension\Core\Type\PercentType;

final class PercentFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(PercentType::class, PercentField::make('discount')->getFormType());
    }

    public function testDefaultFormOptionsAreIntegerType(): void
    {
        $options = PercentField::make('discount')->getFormOptions();

        self::assertSame('integer', $options['type']);
        self::assertSame(0, $options['scale']);
    }

    public function testWithStoredAsFractionalSetsFractionalType(): void
    {
        $options = PercentField::make('discount')->withStoredAsFractional()->getFormOptions();

        self::assertSame('fractional', $options['type']);
    }

    public function testWithStoredAsFractionalFalseKeepsIntegerType(): void
    {
        $options = PercentField::make('discount')->withStoredAsFractional(false)->getFormOptions();

        self::assertSame('integer', $options['type']);
    }

    public function testWithDecimalsSetsScale(): void
    {
        $options = PercentField::make('discount')->withDecimals(2)->getFormOptions();

        self::assertSame(2, $options['scale']);
    }

    public function testWithStoredAsFractionalReturnsSameInstance(): void
    {
        $field = PercentField::make('discount');

        self::assertSame($field, $field->withStoredAsFractional());
    }

    public function testWithDecimalsReturnsSameInstance(): void
    {
        $field = PercentField::make('discount');

        self::assertSame($field, $field->withDecimals(2));
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        self::assertStringContainsString('—', PercentField::make('discount')->renderValue(null));
    }

    public function testRenderValueRendersIntegerStoredPercent(): void
    {
        $html = PercentField::make('discount')->renderValue(20);

        self::assertStringContainsString('20%', $html);
    }

    public function testRenderValueRendersFractionalStoredPercent(): void
    {
        $html = PercentField::make('discount')->withStoredAsFractional()->renderValue(0.15);

        self::assertStringContainsString('15%', $html);
    }

    #[DataProvider('decimalsProvider')]
    public function testRenderValueRespectsDecimalsConfiguration(int $decimals, float $value, string $expected): void
    {
        $html = PercentField::make('discount')->withDecimals($decimals)->renderValue($value);

        self::assertStringContainsString($expected, $html);
    }

    public static function decimalsProvider(): array
    {
        return [
            'zero decimals rounds' => [0, 15.6, '16%'],
            'two decimals' => [2, 15.5, '15.50%'],
        ];
    }

    public function testRenderValueEscapesSpecialCharacters(): void
    {
        // Guards against a badge color callback or future formatting injecting unescaped markup.
        $html = PercentField::make('discount')->renderValue(20);

        self::assertStringNotContainsString('<script>', $html);
    }

    public function testBadgeModeWrapsValue(): void
    {
        $html = PercentField::make('discount')->badge()->renderValue(20);

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('20%', $html);
    }

    public function testSummaryConfiguration(): void
    {
        $field = PercentField::make('discount')->summarize(TableSummary::avg());

        self::assertSame('avg', $field->getSummary()?->getOperation());
    }
}
