<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\UrlType;

final class UrlField extends AbstractField
{
    private const int DEFAULT_TRUNCATE_LENGTH = 40;

    private int $truncateLength = self::DEFAULT_TRUNCATE_LENGTH;

    public function withTruncateLength(int $length): static
    {
        $this->truncateLength = $length;

        return $this;
    }

    public function getFormType(): string
    {
        return UrlType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), ['empty_data' => '']);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $url = (string) $value;
        $escapedUrl = htmlspecialchars($url, ENT_QUOTES);
        $displayText = mb_strlen($url) > $this->truncateLength
            ? mb_substr($url, 0, $this->truncateLength) . '…'
            : $url;
        $escapedDisplay = htmlspecialchars($displayText, ENT_QUOTES);

        return sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">%s</a>',
            $escapedUrl,
            $escapedDisplay
        );
    }
}
