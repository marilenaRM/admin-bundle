<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\TimezoneField;
use Symfony\Component\Form\Extension\Core\Type\TimezoneType;

final class TimezoneFieldTest extends TestCase
{
    private TimezoneField $field;

    protected function setUp(): void
    {
        $this->field = TimezoneField::make('timezone')->withLocale('en');
    }

    public function testGetFormType(): void
    {
        self::assertSame(TimezoneType::class, $this->field->getFormType());
    }

    public function testGetFormOptionsContainsExpectedIntlKeys(): void
    {
        $options = $this->field->getFormOptions();

        self::assertSame('string', $options['input']);
        self::assertTrue($options['intl']);
        self::assertSame('en', $options['choice_translation_locale']);
    }

    public function testGetFormOptionsChoiceTranslationLocaleDefaultsToLocaleGetDefault(): void
    {
        $field = TimezoneField::make('timezone');

        self::assertArrayHasKey('choice_translation_locale', $field->getFormOptions());
        self::assertSame(\Locale::getDefault(), $field->getFormOptions()['choice_translation_locale']);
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
            'invalid code falls back to raw escaped value' => ['Not/AZone', 'Not/AZone'],
        ];
    }

    public function testRenderValueWithKnownIdentifierReturnsLocalizedName(): void
    {
        self::assertSame('Central European Time (Paris)', $this->field->renderValue('Europe/Paris'));
    }

    public function testRenderValueEscapesXssOnFallback(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $this->field->renderValue('<script>alert(1)</script>'),
        );
    }

    public function testBadgeRendersSpan(): void
    {
        $html = $this->field->badge()->renderValue('Europe/Paris');

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('Paris', $html);
    }
}
