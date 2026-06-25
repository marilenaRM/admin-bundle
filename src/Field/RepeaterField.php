<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\RepeaterType;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RepeaterField extends AbstractField
{
    private ?TranslatorInterface $translator = null;

    public function withTranslator(TranslatorInterface $translator): static
    {
        $this->translator = $translator;

        return $this;
    }

    /** @var class-string */
    private string $entryType;
    /** @var array<string, mixed> */
    private array $entryOptions = [];
    private bool $allowAdd = true;
    private bool $allowDelete = true;
    private bool $allowReorder = false;
    /** @var array<string, string> */
    private array $columns = [];
    private ?string $subtotalField = null;
    private bool $showTotal = false;

    /** @param class-string $entryType */
    public static function forType(string $name, string $entryType): static
    {
        $field = new static($name);
        $field->entryType = $entryType;

        return $field;
    }

    /** @param array<string, mixed> $entryOptions */
    public function setEntryOptions(array $entryOptions): static
    {
        $this->entryOptions = $entryOptions;

        return $this;
    }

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

    public function withReorder(bool $reorder = true): static
    {
        $this->allowReorder = $reorder;

        return $this;
    }

    /** @param array<string, string> $columns */
    public function withColumns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function withSubtotal(string $field): static
    {
        $this->subtotalField = $field;

        return $this;
    }

    public function withTotal(bool $total = true): static
    {
        $this->showTotal = $total;

        return $this;
    }

    public function getFormType(): string
    {
        return RepeaterType::class;
    }

    public function getFormOptions(): array
    {
        if (!isset($this->entryType)) {
            throw new \LogicException(sprintf('Call %s::forType() instead of new() to build a RepeaterField.', self::class));
        }

        return array_merge(parent::getFormOptions(), [
            'entry_type' => $this->entryType,
            'entry_options' => $this->entryOptions,
            'allow_add' => $this->allowAdd,
            'allow_delete' => $this->allowDelete,
            'by_reference' => false,
            'columns' => $this->columns,
            'allow_reorder' => $this->allowReorder,
            'subtotal_field' => $this->subtotalField,
            'show_total' => $this->showTotal,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        $items = is_iterable($value) ? iterator_to_array($value, false) : [$value];

        if ($items === []) {
            return '<span class="text-gray-400">—</span>';
        }

        $columnKeys = array_keys($this->columns);

        if ($columnKeys === []) {
            $labels = array_map(
                static fn (mixed $item): string => is_object($item) && method_exists($item, '__toString')
                    ? htmlspecialchars((string) $item, ENT_QUOTES)
                    : htmlspecialchars(is_object($item) ? $item::class : (string) $item, ENT_QUOTES),
                $items,
            );

            return implode(', ', $labels);
        }

        $accessor = PropertyAccess::createPropertyAccessor();

        $thead = '<thead><tr>' . implode('', array_map(
            fn (string $label): string => '<th class="px-2 py-1 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . htmlspecialchars($this->translator !== null ? $this->translator->trans($label) : $label, ENT_QUOTES) . '</th>',
            array_values($this->columns),
        )) . '</tr></thead>';

        $rows = '';
        foreach ($items as $item) {
            $cells = '';
            foreach ($columnKeys as $col) {
                try {
                    $cell = $accessor->getValue($item, $col);
                    $escaped = htmlspecialchars((string) ($cell ?? ''), ENT_QUOTES);
                } catch (\Exception) {
                    $escaped = '';
                }
                $cells .= '<td class="px-2 py-1 text-sm text-gray-900">' . $escaped . '</td>';
            }
            $rows .= '<tr class="border-t border-gray-100">' . $cells . '</tr>';
        }

        return '<table class="min-w-full text-left">' . $thead . '<tbody>' . $rows . '</tbody></table>';
    }
}
