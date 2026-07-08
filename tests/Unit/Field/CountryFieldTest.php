<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\CountryField;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class CountryFieldTest extends TestCase
{
    private CountryField $field;

    protected function setUp(): void
    {
        $this->field = CountryField::make('country')->withLocale('en');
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
            'known value returns localized name' => ['FR', 'France'],
            'invalid code falls back to raw escaped value' => ['XX', 'XX'],
            'malformed code falls back to raw escaped value' => ['ZZZ', 'ZZZ'],
        ];
    }

    public function testRenderValueEscapesXssOnFallback(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $this->field->renderValue('<script>alert(1)</script>'),
        );
    }

    public function testRenderValueWithFrenchLocale(): void
    {
        $field = CountryField::make('country')->withLocale('fr');

        self::assertSame('France', $field->renderValue('FR'));
    }

    public function testWithFlagRendersEmojiFlagAndLocalizedName(): void
    {
        $field = CountryField::make('country')->withLocale('en')->withFlag();

        self::assertTrue($field->hasFlag());
        self::assertSame('🇫🇷 France', $field->renderValue('FR'));
    }

    public function testWithoutFlagByDefaultDoesNotRenderFlag(): void
    {
        self::assertFalse($this->field->hasFlag());
        self::assertSame('France', $this->field->renderValue('FR'));
        self::assertStringNotContainsString('🇫🇷', $this->field->renderValue('FR'));
    }

    public function testBadgeRendersSpan(): void
    {
        $html = $this->field->badge()->renderValue('FR');

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('France', $html);
    }
}
