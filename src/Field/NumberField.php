<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\NumberType;

final class NumberField extends AbstractField
{
    public function getFormType(): string
    {
        return NumberType::class;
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
