<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\DateType;

final class DateField extends AbstractField implements GroupableFieldInterface
{
    use GroupableFieldTrait;

    private string $format = 'd/m/Y';

    public function withFormat(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getDefaultSortDirection(): string
    {
        return 'DESC';
    }

    public function getFormType(): string
    {
        return DateType::class;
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
            $formatted = $value->format($this->format);
            $escaped = htmlspecialchars($formatted, ENT_QUOTES);

            return $this->isBadge()
                ? $this->wrapWithBadge($escaped, $formatted)
                : '<span class="text-gray-600 text-sm">' . $escaped . '</span>';
        }

        $escaped = htmlspecialchars((string) $value, ENT_QUOTES);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }
}
