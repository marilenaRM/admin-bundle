<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\RepeaterType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

/**
 * Editable list of scalar values (BKL-254) — add/remove rows of plain text,
 * unlike KeyValueField (key/value pairs) or CollectionField (arbitrary
 * compound entry types).
 *
 * Reuses RepeaterType/the `lumine-repeater` Stimulus controller as-is: a
 * scalar TextType entry with no configured columns renders through
 * RepeaterField's existing non-compound row path (see
 * templates/components/_section.html.twig), so no new form type or
 * controller is needed for the "add/remove rows" UI.
 */
final class ArrayField extends AbstractField
{
    private const int DEFAULT_TRUNCATE_AT = 6;

    private bool $allowAdd = true;
    private bool $allowDelete = true;
    private int $truncateAt = self::DEFAULT_TRUNCATE_AT;

    public function allowAdd(bool $allow = true): static
    {
        $this->allowAdd = $allow;

        return $this;
    }

    public function allowDelete(bool $allow = true): static
    {
        $this->allowDelete = $allow;

        return $this;
    }

    /**
     * Maximum number of badges shown in the rendered list before collapsing
     * the rest into a "+N" badge. Set to 0 to disable truncation.
     */
    public function withTruncateAt(int $count): static
    {
        $this->truncateAt = $count;

        return $this;
    }

    public function getFormType(): string
    {
        return RepeaterType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'entry_type' => TextType::class,
            'entry_options' => ['label' => false],
            'allow_add' => $this->allowAdd,
            'allow_delete' => $this->allowDelete,
            'by_reference' => false,
            'columns' => [],
            'allow_reorder' => false,
            'subtotal_field' => null,
            'show_total' => false,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if (!is_array($value) || $value === []) {
            return '<span class="text-gray-400">—</span>';
        }

        $items = array_values(array_filter(
            $value,
            static fn (mixed $v): bool => is_scalar($v) && (string) $v !== '',
        ));

        if ($items === []) {
            return '<span class="text-gray-400">—</span>';
        }

        $visible = $this->truncateAt > 0 && \count($items) > $this->truncateAt
            ? \array_slice($items, 0, $this->truncateAt)
            : $items;

        $badges = array_map(
            static fn (mixed $item): string => sprintf(
                '<span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800 dark:bg-gray-700 dark:text-gray-200">%s</span>',
                htmlspecialchars((string) $item, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
            ),
            $visible,
        );

        if ($this->truncateAt > 0 && \count($items) > $this->truncateAt) {
            $badges[] = sprintf(
                '<span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500 dark:bg-gray-700 dark:text-gray-400">+%d</span>',
                \count($items) - $this->truncateAt,
            );
        }

        return '<span class="flex flex-wrap gap-1">' . implode('', $badges) . '</span>';
    }
}
