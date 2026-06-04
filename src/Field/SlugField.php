<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\SlugType;

final class SlugField extends AbstractField
{
    private string $sourceField = '';

    public static function make(string $name): static
    {
        return static::new($name);
    }

    public function generatedFrom(string $sourceField): static
    {
        $this->sourceField = $sourceField;

        return $this;
    }

    public function getFormType(): string
    {
        return SlugType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'source_field' => $this->sourceField,
            'empty_data' => '',
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $escaped = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<code class="text-sm font-mono text-gray-600 dark:text-gray-300">' . $escaped . '</code>';
    }
}
