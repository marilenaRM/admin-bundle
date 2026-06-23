<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\RangeType;

final class RangeField extends AbstractField
{
    private ?float $min = null;
    private ?float $max = null;
    private ?float $step = null;

    public function withMin(float $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function withMax(float $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function withStep(float $step): static
    {
        $this->step = $step;

        return $this;
    }

    /** @deprecated Use withMin() instead */
    public function min(float $min): static
    {
        trigger_error(sprintf('"%s::min()" is deprecated, use "withMin()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withMin($min);
    }

    /** @deprecated Use withMax() instead */
    public function max(float $max): static
    {
        trigger_error(sprintf('"%s::max()" is deprecated, use "withMax()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withMax($max);
    }

    /** @deprecated Use withStep() instead */
    public function step(float $step): static
    {
        trigger_error(sprintf('"%s::step()" is deprecated, use "withStep()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withStep($step);
    }

    public function getFormType(): string
    {
        return RangeType::class;
    }

    public function getFormOptions(): array
    {
        $attr = [];

        if ($this->min !== null) {
            $attr['min'] = $this->min;
        }

        if ($this->max !== null) {
            $attr['max'] = $this->max;
        }

        if ($this->step !== null) {
            $attr['step'] = $this->step;
        }

        return array_merge(parent::getFormOptions(), ['attr' => $attr]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        return '<span class="font-mono">' . htmlspecialchars((string) $value, ENT_QUOTES) . '</span>';
    }
}
