<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\CodeEditorType;

/**
 * Code editing field with syntax highlighting (BKL-254).
 *
 * Backed by CodeMirror 6, loaded through importmap/AssetMapper and mounted
 * by a lazy Stimulus controller (`lumine-code-editor`, stimulusFetch:
 * 'lazy') — the CodeMirror JS is only downloaded on pages that actually use
 * this field. The editor theme follows the admin's dark-mode toggle.
 */
final class CodeEditorField extends AbstractField
{
    public const string LANG_PLAIN = 'plain';
    public const string LANG_JAVASCRIPT = 'javascript';
    public const string LANG_JSON = 'json';
    public const string LANG_HTML = 'html';
    public const string LANG_CSS = 'css';
    public const string LANG_PHP = 'php';
    public const string LANG_MARKDOWN = 'markdown';

    private const array SUPPORTED_LANGUAGES = [
        self::LANG_PLAIN,
        self::LANG_JAVASCRIPT,
        self::LANG_JSON,
        self::LANG_HTML,
        self::LANG_CSS,
        self::LANG_PHP,
        self::LANG_MARKDOWN,
    ];

    private const int RENDER_VALUE_EXCERPT_LENGTH = 150;

    private string $language = self::LANG_PLAIN;

    public function withLanguage(string $language): static
    {
        if (!in_array($language, self::SUPPORTED_LANGUAGES, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Unsupported language "%s". Supported languages are: %s.',
                $language,
                implode(', ', self::SUPPORTED_LANGUAGES),
            ));
        }

        $this->language = $language;

        return $this;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getFormType(): string
    {
        return CodeEditorType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'language' => $this->language,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $text = (string) $value;
        $excerpt = mb_strlen($text) > self::RENDER_VALUE_EXCERPT_LENGTH
            ? mb_substr($text, 0, self::RENDER_VALUE_EXCERPT_LENGTH) . '…'
            : $text;

        return sprintf(
            '<code class="text-xs font-mono text-gray-700 dark:text-gray-300">%s</code>',
            htmlspecialchars($excerpt, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
        );
    }
}
