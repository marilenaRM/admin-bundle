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

        return '<span class="font-mono">' . htmlspecialchars(number_format((float) $value, 2), ENT_QUOTES) . '</span>';
    }
}
