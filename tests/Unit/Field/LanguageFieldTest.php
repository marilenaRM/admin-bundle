<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\LanguageField;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class LanguageFieldTest extends TestCase
{
    private LanguageField $field;

    protected function setUp(): void
    {
        $this->field = LanguageField::make('language')->withLocale('en');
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
            'known value returns localized name' => ['fr', 'French'],
            'invalid code falls back to raw escaped value' => ['xx', 'xx'],
            'malformed code falls back to raw escaped value' => ['zzzzz', 'zzzzz'],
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
        $field = LanguageField::make('language')->withLocale('fr');

        self::assertSame('anglais', $field->renderValue('en'));
    }

    public function testBadgeRendersSpan(): void
    {
        $html = $this->field->badge()->renderValue('fr');

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('French', $html);
    }
}
