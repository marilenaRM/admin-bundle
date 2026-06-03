<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\KeyValueType;

final class KeyValueField extends AbstractField
{
    private int $rows = 6;

    public function setRows(int $rows): static
    {
        $this->rows = $rows;

        return $this;
    }

    public function getFormType(): string
    {
        return KeyValueType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'attr' => ['rows' => $this->rows, 'class' => 'font-mono text-sm'],
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === [] || !is_array($value)) {
            return '<span class="text-gray-400">—</span>';
        }

        $rows = [];

        foreach ($value as $k => $v) {
            $escapedK = htmlspecialchars((string) $k, ENT_QUOTES);
            $escapedV = htmlspecialchars(
                is_scalar($v) ? (string) $v : (json_encode($v) ?: ''),
                ENT_QUOTES
            );
            $rows[] = sprintf(
                '<tr><td class="font-mono text-xs text-gray-500 pr-3 py-0.5">%s</td><td class="text-sm py-0.5">%s</td></tr>',
                $escapedK,
                $escapedV
            );
        }

        return '<table class="text-left">' . implode('', $rows) . '</table>';
    }
}
