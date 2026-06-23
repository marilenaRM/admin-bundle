<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

trait GroupableFieldTrait
{
    private bool $groupable = false;

    /**
     * Marks this field as groupable.
     *
     * NOTE: The public method is named `groupable()` — not `withGroupable()` — following
     * the Filament convention explicitly required by BKL-094. This is a deliberate exception
     * to the project-wide `with*` fluent-setter rule.
     */
    public function groupable(bool $groupable = true): static
    {
        $this->groupable = $groupable;

        return $this;
    }

    public function isGroupable(): bool
    {
        return $this->groupable;
    }

    /**
     * Returns a stable scalar key for group boundary detection and ordering.
     * Suitable for use as an array key or sort comparator input.
     */
    public function getGroupSortValue(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            $value instanceof \BackedEnum => (string) $value->value,
            $value instanceof \UnitEnum => $value->name,
            $value instanceof \Stringable => (string) $value,
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /**
     * Returns a human-facing label for the group identified by the given raw field value.
     * Returns plain unescaped text — the Twig layer is responsible for escaping.
     * An empty return value signals "no group"; templates should use the 'group.empty' translation key.
     */
    public function getGroupLabelFor(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof \DateTimeInterface => $value->format('d/m/Y'),
            $value instanceof \BackedEnum => method_exists($value, 'label') ? $value->label() : (string) $value->value,
            $value instanceof \UnitEnum => $value->name,
            $value instanceof \Stringable => (string) $value,
            is_scalar($value) => (string) $value,
            default => '',
        };
    }
}
