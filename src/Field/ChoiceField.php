<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class ChoiceField extends AbstractField
{
    /** @var array<string, string|int|bool> */
    private array $choices = [];
    private bool $expanded = false;
    private bool $multiple = false;

    /** @param array<string, string|int|bool> $choices */
    public function setChoices(array $choices): static
    {
        $this->choices = $choices;

        return $this;
    }

    public function expanded(bool $expanded = true): static
    {
        $this->expanded = $expanded;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    public function getFormType(): string
    {
        return ChoiceType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'choices' => $this->choices,
            'expanded' => $this->expanded,
            'multiple' => $this->multiple,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        if (is_array($value) || $value instanceof \Traversable) {
            $items = is_array($value) ? $value : iterator_to_array($value, false);
            if ($items === []) {
                return '<span class="text-gray-400">—</span>';
            }
            $labels = array_map(fn (mixed $v): string => $this->resolveLabel($v), $items);

            return implode(', ', $labels);
        }

        return $this->resolveLabel($value);
    }

    private function resolveLabel(mixed $value): string
    {
        $label = array_search($value, $this->choices, strict: true);

        return $label !== false
            ? htmlspecialchars((string) $label, ENT_QUOTES)
            : htmlspecialchars((string) $value, ENT_QUOTES);
    }
}
