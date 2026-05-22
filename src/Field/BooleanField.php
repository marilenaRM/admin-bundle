<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

final class BooleanField extends AbstractField
{
    public function getFormType(): string
    {
        return CheckboxType::class;
    }

    public function renderValue(mixed $value): string
    {
        if ($value) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Oui</span>';
        }

        return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Non</span>';
    }
}
