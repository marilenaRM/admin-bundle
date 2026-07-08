<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\PercentType;

final class PercentField extends AbstractField
{
    use SummarizableFieldTrait;

    private bool $storedAsFractional = false;
    private int $decimals = 0;

    /**
     * Whether the underlying value is stored as a fraction of 1 (0.15 for 15%)
     * rather than as a plain percentage number (15 for 15%). Defaults to false.
     */
    public function withStoredAsFractional(bool $fractional = true): static
    {
        $this->storedAsFractional = $fractional;

        return $this;
    }

    /** Number of decimals shown on index/detail. Defaults to 0. */
    public function withDecimals(int $decimals): static
    {
        $this->decimals = $decimals;

        return $this;
    }

    public function getFormType(): string
    {
        return PercentType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'type' => $this->storedAsFractional ? 'fractional' : 'integer',
            'scale' => $this->decimals,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        $displayValue = $this->storedAsFractional ? ((float) $value * 100) : (float) $value;
        $escaped = htmlspecialchars(number_format($displayValue, $this->decimals) . '%', ENT_QUOTES);

        if ($this->isBadge()) {
            return $this->wrapWithBadge($escaped, $value);
        }

        return '<span class="font-mono">' . $escaped . '</span>';
    }
}
