<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

final class BooleanFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(CheckboxType::class, BooleanField::make('active')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = BooleanField::make('active')->setLabel('Actif')->getFormOptions();

        self::assertSame('Actif', $options['label']);
        self::assertFalse($options['required']);
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $containsText): void
    {
        self::assertStringContainsString($containsText, BooleanField::make('active')->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'true'  => [true, 'Oui'],
            'false' => [false, 'Non'],
            'null'  => [null, '—'],
            'zero'  => [0, 'Non'],
            'one'   => [1, 'Oui'],
        ];
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = BooleanField::make('active')->badge()->renderValue(true);
        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('Oui', $html);
    }

    public function testBadgeWithColorMapTrueGreen(): void
    {
        $field = BooleanField::make('active')->badge()->colors(['1' => 'green', '0' => 'red']);
        self::assertSame('<span class="badge badge-green">Oui</span>', $field->renderValue(true));
        self::assertSame('<span class="badge badge-red">Non</span>', $field->renderValue(false));
    }

    public function testWithSwitchDefaultsFalse(): void
    {
        self::assertFalse(BooleanField::make('active')->isSwitch());
    }

    public function testWithSwitchEnablesMode(): void
    {
        self::assertTrue(BooleanField::make('active')->withSwitch()->isSwitch());
    }

    public function testWithSwitchRenderValueTrue(): void
    {
        $html = BooleanField::make('active')->withSwitch()->renderValue(true);
        self::assertStringContainsString('role="switch"', $html);
        self::assertStringContainsString('aria-checked="true"', $html);
    }

    public function testWithSwitchRenderValueFalse(): void
    {
        $html = BooleanField::make('active')->withSwitch()->renderValue(false);
        self::assertStringContainsString('aria-checked="false"', $html);
    }

    public function testWithSwitchRenderValueNull(): void
    {
        $html = BooleanField::make('active')->withSwitch()->renderValue(null);
        self::assertStringContainsString('text-gray-400', $html);
    }

    public function testWithSwitchReturnsSelf(): void
    {
        $field = BooleanField::make('active');
        self::assertInstanceOf(BooleanField::class, $field->withSwitch());
    }

    public function testGetFormOptionsInSwitchModeAddsAttr(): void
    {
        $options = BooleanField::make('active')->withSwitch()->getFormOptions();
        self::assertArrayHasKey('attr', $options);
        self::assertArrayHasKey('data-lumine-switch', $options['attr']);
    }
}
