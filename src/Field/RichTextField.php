<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\RichTextType;

final class RichTextField extends AbstractField
{
    private array $toolbar = [];

    public function withToolbar(array $items): static
    {
        $this->toolbar = $items;

        return $this;
    }

    public function getFormType(): string
    {
        return RichTextType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'toolbar' => $this->toolbar,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }
        $text = strip_tags((string) $value);
        $excerpt = mb_strlen($text) > 150 ? mb_substr($text, 0, 150) . '…' : $text;

        return htmlspecialchars($excerpt, ENT_QUOTES);
    }

    public function renderDetailValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        // Allow only safe structural tags; strip all attributes to prevent event-handler injection.
        $allowed = '<p><strong><b><em><i><u><s><ul><ol><li><blockquote><code><pre><br><hr>';
        $safe = strip_tags((string) $value, $allowed);

        return (string) preg_replace('/<([a-z][a-z0-9]*)[\s\/][^>]*>/i', '<$1>', $safe);
    }
}
