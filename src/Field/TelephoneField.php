<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\TelType;

final class TelephoneField extends AbstractField
{
    public function getFormType(): string
    {
        return TelType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), ['empty_data' => '']);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $phone = (string) $value;
        $escaped = htmlspecialchars($phone, ENT_QUOTES);
        // Strip everything except digits and a leading "+" for the tel: URI, per RFC 3966.
        $telUri = preg_replace('/[^\d+]/', '', $phone) ?? '';

        return sprintf(
            '<a href="tel:%s" class="text-indigo-600 hover:underline">%s</a>',
            htmlspecialchars($telUri, ENT_QUOTES),
            $escaped
        );
    }
}
