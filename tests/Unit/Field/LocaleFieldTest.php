<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\LocaleField;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class LocaleFieldTest extends TestCase
{
    private LocaleField $field;

    protected function setUp(): void
    {
        $this->field = LocaleField::make('locale')->withLocale('en');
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
            'known value returns localized name' => ['fr_CA', 'French (Canada)'],
            'invalid code falls back to raw escaped value' => ['not-a-locale', 'not-a-locale'],
        ];
    }

    public function testRenderValueEscapesXssOnFallback(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            $this->field->renderValue('<script>alert(1)</script>'),
        );
    }

    public function testWithLocaleConfiguresDisplayLocaleNotStoredValue(): void
    {
        // The stored value stays the raw locale code (fr_FR); ->withLocale() only
        // changes the *display* language used to render its label.
        $englishDisplay = LocaleField::make('locale')->withLocale('en');
        $frenchDisplay = LocaleField::make('locale')->withLocale('fr');

        self::assertSame('French (France)', $englishDisplay->renderValue('fr_FR'));
        self::assertSame('français (France)', $frenchDisplay->renderValue('fr_FR'));
    }

    public function testBadgeRendersSpan(): void
    {
        $html = $this->field->badge()->renderValue('fr_CA');

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('French (Canada)', $html);
    }
}
