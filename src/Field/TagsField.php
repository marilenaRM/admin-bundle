<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\TagsType;

final class TagsField extends AbstractField
{
    public static function make(string $name): static
    {
        return static::new($name);
    }

    public function getFormType(): string
    {
        return TagsType::class;
    }

    public function renderValue(mixed $value): string
    {
        if (!is_array($value) || $value === []) {
            return '<span class="text-gray-400">—</span>';
        }

        $pills = array_map(
            static fn (string $tag): string => sprintf(
                '<span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300">%s</span>',
                htmlspecialchars($tag, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
            ),
            array_filter(
                array_values($value),
                static fn (mixed $t): bool => is_string($t) && $t !== '',
            ),
        );

        if ($pills === []) {
            return '<span class="text-gray-400">—</span>';
        }

        return '<span class="flex flex-wrap gap-1">' . implode('', $pills) . '</span>';
    }
}
