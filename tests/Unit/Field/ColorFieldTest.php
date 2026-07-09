<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\ColorField;
use Symfony\Component\Form\Extension\Core\Type\ColorType;

final class ColorFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(ColorType::class, ColorField::make('color')->getFormType());
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        $html = ColorField::make('color')->renderValue(null);
        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueReturnsPlaceholderForEmptyString(): void
    {
        $html = ColorField::make('color')->renderValue('');
        self::assertStringContainsString('—', $html);
    }

    /**
     * @dataProvider validColorProvider
     */
    public function testRenderValueAcceptsValidFormats(string $color): void
    {
        $html = ColorField::make('color')->renderValue($color);
        self::assertStringContainsString($color, $html);
        self::assertStringContainsString('background-color', $html);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validColorProvider(): array
    {
        return [
            '3-digit hex' => ['#abc'],
            '3-digit hex uppercase' => ['#ABC'],
            '6-digit hex' => ['#aabbcc'],
            '6-digit hex uppercase' => ['#AABBCC'],
            '4-digit hex (CSS Level 4)' => ['#abcd'],
            '4-digit hex uppercase' => ['#ABCD'],
            '8-digit hex (CSS Level 4)' => ['#aabbccdd'],
            '8-digit hex uppercase' => ['#AABBCCDD'],
        ];
    }

    /**
     * @dataProvider invalidColorProvider
     */
    public function testRenderValueRejectsInvalidFormats(string $color): void
    {
        $html = ColorField::make('color')->renderValue($color);
        self::assertStringContainsString('—', $html);
        self::assertStringNotContainsString('background-color', $html);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidColorProvider(): array
    {
        return [
            '2-digit hex' => ['#ab'],
            '5-digit hex' => ['#abcde'],
            '7-digit hex' => ['#abcdef1'],
            '9-digit hex' => ['#aabbccdd1'],
            'no hash' => ['aabbcc'],
            'rgb() notation' => ['rgb(0,0,0)'],
            'named color' => ['red'],
        ];
    }
}
