<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\PropertyAccess\PropertyAccess;

final class OneToManyField extends AbstractField
{
    /** @var string[] */
    private array $columns = [];

    /** @param string[] $columns */
    public function setColumns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function isShownOnForm(): bool
    {
        return false;
    }

    public function isShownOnIndex(): bool
    {
        return false;
    }

    public function getFormType(): string
    {
        throw new \LogicException(sprintf('%s is read-only and cannot be used in forms.', self::class));
    }

    public function renderValue(mixed $value): string
    {
        $items = $this->toList($value);

        if ($items === []) {
            return '<span class="text-ink-400">—</span>';
        }

        return $this->columns !== []
            ? $this->renderAsTable($items)
            : $this->renderAsList($items);
    }

    /** @return list<mixed> */
    private function toList(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if ($value instanceof \Traversable) {
            return iterator_to_array($value, false);
        }

        return is_array($value) ? array_values($value) : [$value];
    }

    /** @param list<mixed> $items */
    private function renderAsList(array $items): string
    {
        $rows = '';
        foreach ($items as $item) {
            $label = is_object($item) && method_exists($item, '__toString')
                ? htmlspecialchars((string) $item, ENT_QUOTES)
                : htmlspecialchars(is_object($item) ? $item::class : (string) $item, ENT_QUOTES);
            $rows .= sprintf('<li class="py-1 text-sm text-ink-900 dark:text-white">%s</li>', $label);
        }

        return sprintf('<ul class="divide-y divide-ink-100 dark:divide-ink-700 -my-1">%s</ul>', $rows);
    }

    /** @param list<mixed> $items */
    private function renderAsTable(array $items): string
    {
        $headers = '';
        foreach ($this->columns as $col) {
            $headers .= sprintf(
                '<th class="px-3 py-2 text-left text-xs font-medium text-ink-500 dark:text-ink-400 uppercase tracking-wider whitespace-nowrap">%s</th>',
                htmlspecialchars(ucfirst($col), ENT_QUOTES),
            );
        }

        $accessor = PropertyAccess::createPropertyAccessor();
        $rows = '';
        foreach ($items as $item) {
            $cells = '';
            foreach ($this->columns as $col) {
                try {
                    $raw = $accessor->getValue($item, $col);
                    $cell = $raw === null
                        ? '<span class="text-ink-400">—</span>'
                        : htmlspecialchars((string) $raw, ENT_QUOTES);
                } catch (\Throwable) {
                    $cell = '<span class="text-ink-400">—</span>';
                }
                $cells .= sprintf('<td class="px-3 py-2 text-sm text-ink-900 dark:text-white">%s</td>', $cell);
            }
            $rows .= sprintf('<tr class="border-t border-ink-100 dark:border-ink-700">%s</tr>', $cells);
        }

        return sprintf(
            '<div class="overflow-x-auto rounded border border-ink-200 dark:border-ink-700">'
            . '<table class="min-w-full">'
            . '<thead class="bg-ink-50 dark:bg-ink-900"><tr>%s</tr></thead>'
            . '<tbody>%s</tbody>'
            . '</table></div>',
            $headers,
            $rows,
        );
    }
}
