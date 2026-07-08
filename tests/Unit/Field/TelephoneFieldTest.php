<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\TelephoneField;
use Symfony\Component\Form\Extension\Core\Type\TelType;

final class TelephoneFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(TelType::class, TelephoneField::make('phone')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = TelephoneField::make('phone')->setLabel('Téléphone')->getFormOptions();

        self::assertSame('Téléphone', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['empty_data']);
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        self::assertStringContainsString('—', TelephoneField::make('phone')->renderValue(null));
    }

    public function testRenderValueReturnsPlaceholderForEmptyString(): void
    {
        self::assertStringContainsString('—', TelephoneField::make('phone')->renderValue(''));
    }

    #[DataProvider('telUriProvider')]
    public function testRenderValueBuildsTelUri(string $input, string $expectedUri): void
    {
        $html = TelephoneField::make('phone')->renderValue($input);

        self::assertStringContainsString('href="tel:' . $expectedUri . '"', $html);
        self::assertStringContainsString('>' . $input . '<', $html);
    }

    public static function telUriProvider(): array
    {
        return [
            'french local format' => ['01 23 45 67 89', '0123456789'],
            'international format' => ['+33 1 23 45 67 89', '+33123456789'],
            'dashed format' => ['01-23-45-67-89', '0123456789'],
            'dotted format' => ['01.23.45.67.89', '0123456789'],
        ];
    }

    public function testRenderValueEscapesSpecialCharacters(): void
    {
        $html = TelephoneField::make('phone')->renderValue('"><script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $html);
    }
}
