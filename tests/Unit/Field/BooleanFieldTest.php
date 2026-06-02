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
        self::assertSame(CheckboxType::class, BooleanField::new('active')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = BooleanField::new('active')->setLabel('Actif')->getFormOptions();

        self::assertSame('Actif', $options['label']);
        self::assertFalse($options['required']);
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $containsText): void
    {
        self::assertStringContainsString($containsText, BooleanField::new('active')->renderValue($value));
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
        $html = BooleanField::new('active')->badge()->renderValue(true);
        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('Oui', $html);
    }

    public function testBadgeWithColorMapTrueGreen(): void
    {
        $field = BooleanField::new('active')->badge()->colors(['1' => 'green', '0' => 'red']);
        self::assertSame('<span class="badge badge-green">Oui</span>', $field->renderValue(true));
        self::assertSame('<span class="badge badge-red">Non</span>', $field->renderValue(false));
    }
}
