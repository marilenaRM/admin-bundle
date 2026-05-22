<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\DateTimeType;

final class DateTimeField extends AbstractField
{
    private string $format = 'd/m/Y H:i';

    public function setFormat(string $format): static
    {
        $this->format = $format;
        return $this;
    }

    public function getFormType(): string
    {
        return DateTimeType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), ['widget' => 'single_text']);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        if ($value instanceof \DateTimeInterface) {
            return '<span class="text-gray-600 text-sm">' . $value->format($this->format) . '</span>';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES);
    }
}
