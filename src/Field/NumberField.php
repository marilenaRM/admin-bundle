<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\NumberType;

final class NumberField extends AbstractField
{
    use SummarizableFieldTrait;

    private ?float $min = null;
    private ?float $max = null;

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

    /** @deprecated Use withMin() instead */
    public function setMin(float $min): static
    {
        trigger_error(sprintf('"%s::setMin()" is deprecated, use "withMin()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withMin($min);
    }

    /** @deprecated Use withMax() instead */
    public function setMax(float $max): static
    {
        trigger_error(sprintf('"%s::setMax()" is deprecated, use "withMax()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withMax($max);
    }

    public function getFormType(): string
    {
        return NumberType::class;
    }

    public function getFormOptions(): array
    {
        $options = parent::getFormOptions();

        $attr = [];
        if ($this->min !== null) {
            $attr['min'] = $this->min;
        }
        if ($this->max !== null) {
            $attr['max'] = $this->max;
        }
        if ($attr !== []) {
            $options['attr'] = array_merge($options['attr'] ?? [], $attr);
        }

        return $options;
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        $escaped = htmlspecialchars(number_format((float) $value, 2), ENT_QUOTES);

        if ($this->isBadge()) {
            return $this->wrapWithBadge($escaped, $value);
        }

        return '<span class="font-mono">' . $escaped . '</span>';
    }
}
