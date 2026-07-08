<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\CodeEditorField;
use Sensiolabs\LumineAdminBundle\Form\Type\CodeEditorType;

final class CodeEditorFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(CodeEditorType::class, CodeEditorField::make('snippet')->getFormType());
    }

    public function testDefaultLanguageIsPlain(): void
    {
        $options = CodeEditorField::make('snippet')->getFormOptions();

        self::assertSame('plain', $options['language']);
        self::assertSame(CodeEditorField::LANG_PLAIN, $options['language']);
    }

    public function testGetLanguageDefaultsToPlain(): void
    {
        self::assertSame(CodeEditorField::LANG_PLAIN, CodeEditorField::make('snippet')->getLanguage());
    }

    public function testWithLanguageAcceptsSupportedLanguage(): void
    {
        $field = CodeEditorField::make('snippet')->withLanguage(CodeEditorField::LANG_PHP);

        self::assertSame(CodeEditorField::LANG_PHP, $field->getLanguage());
        self::assertSame('php', $field->getFormOptions()['language']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function supportedLanguageProvider(): iterable
    {
        yield 'plain' => [CodeEditorField::LANG_PLAIN];
        yield 'javascript' => [CodeEditorField::LANG_JAVASCRIPT];
        yield 'json' => [CodeEditorField::LANG_JSON];
        yield 'html' => [CodeEditorField::LANG_HTML];
        yield 'css' => [CodeEditorField::LANG_CSS];
        yield 'php' => [CodeEditorField::LANG_PHP];
        yield 'markdown' => [CodeEditorField::LANG_MARKDOWN];
    }

    /**
     * @dataProvider supportedLanguageProvider
     */
    public function testWithLanguageAcceptsAllSupportedLanguages(string $language): void
    {
        $field = CodeEditorField::make('snippet')->withLanguage($language);

        self::assertSame($language, $field->getLanguage());
    }

    public function testWithLanguageRejectsUnsupportedLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        CodeEditorField::make('snippet')->withLanguage('python');
    }

    public function testWithLanguageReturnsSameInstance(): void
    {
        $field = CodeEditorField::make('snippet');

        self::assertSame($field, $field->withLanguage(CodeEditorField::LANG_JSON));
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            CodeEditorField::make('snippet')->renderValue(null),
        );
    }

    public function testRenderValueEmptyString(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            CodeEditorField::make('snippet')->renderValue(''),
        );
    }

    public function testRenderValueWrapsInCodeTag(): void
    {
        $html = CodeEditorField::make('snippet')->renderValue('echo "hi";');

        self::assertStringContainsString('<code', $html);
        self::assertStringContainsString('font-mono', $html);
        self::assertStringContainsString('echo &quot;hi&quot;;', $html);
    }

    public function testRenderValueTruncatesAt150(): void
    {
        $longCode = str_repeat('a', 200);
        $result = CodeEditorField::make('snippet')->renderValue($longCode);

        self::assertStringContainsString('…', $result);
        self::assertStringContainsString(str_repeat('a', 150), $result);
        self::assertStringNotContainsString(str_repeat('a', 151), $result);
    }

    public function testRenderValueDoesNotTruncateShortCode(): void
    {
        $result = CodeEditorField::make('snippet')->renderValue('short();');

        self::assertStringNotContainsString('…', $result);
    }

    public function testRenderValueEscapesXss(): void
    {
        $html = CodeEditorField::make('snippet')->renderValue('<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }
}
