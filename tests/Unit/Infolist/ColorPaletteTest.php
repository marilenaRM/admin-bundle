<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Infolist;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Infolist\ColorPalette;

final class ColorPaletteTest extends TestCase
{
    public function testAllValidColorsAreReturned(): void
    {
        foreach (['gray', 'green', 'red', 'yellow', 'blue', 'indigo', 'purple', 'pink'] as $color) {
            self::assertSame($color, ColorPalette::normalize($color), "Color '{$color}' should be valid");
        }
    }

    public function testInvalidStringNormalizesToGray(): void
    {
        self::assertSame('gray', ColorPalette::normalize('magenta'));
        self::assertSame('gray', ColorPalette::normalize('javascript'));
        self::assertSame('gray', ColorPalette::normalize(''));
        self::assertSame('gray', ColorPalette::normalize('<script>'));
    }

    public function testNullNormalizesToGray(): void
    {
        self::assertSame('gray', ColorPalette::normalize(null));
    }

    public function testIntegerNormalizesToGray(): void
    {
        self::assertSame('gray', ColorPalette::normalize(42));
    }

    public function testArrayNormalizesToGray(): void
    {
        self::assertSame('gray', ColorPalette::normalize(['green']));
    }

    public function testBooleanNormalizesToGray(): void
    {
        self::assertSame('gray', ColorPalette::normalize(true));
        self::assertSame('gray', ColorPalette::normalize(false));
    }

    public function testCaseSensitivity(): void
    {
        // Color names are case-sensitive — 'Green' is not a valid color
        self::assertSame('gray', ColorPalette::normalize('Green'));
        self::assertSame('gray', ColorPalette::normalize('BLUE'));
    }
}
