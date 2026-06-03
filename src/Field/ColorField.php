<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\TextType;

final class ColorField extends AbstractField
{
    public function getFormType(): string
    {
        return TextType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'attr' => ['type' => 'color', 'class' => 'h-10 w-20 cursor-pointer rounded border-0 p-0'],
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $str = (string) $value;

        if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $str)) {
            return '<span class="text-gray-400">—</span>';
        }

        $escaped = htmlspecialchars($str, ENT_QUOTES);

        return sprintf(
            '<span class="inline-flex items-center gap-2">'
            . '<span class="inline-block h-5 w-5 rounded border border-gray-300" style="background-color:%s"></span>'
            . '<code class="text-sm font-mono">%s</code>'
            . '</span>',
            $escaped,
            $escaped
        );
    }
}
