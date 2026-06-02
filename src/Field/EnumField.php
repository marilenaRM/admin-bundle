<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\EnumType;

final class EnumField extends AbstractField
{
    /** @var class-string<\BackedEnum> */
    private string $enumClass;

    /** @param class-string<\BackedEnum> $enumClass */
    public static function forEnum(string $name, string $enumClass): static
    {
        $field = new static($name);
        $field->enumClass = $enumClass;

        return $field;
    }

    public function getFormType(): string
    {
        return EnumType::class;
    }

    public function getFormOptions(): array
    {
        if (!isset($this->enumClass)) {
            throw new \LogicException(sprintf('Call %s::forEnum() instead of new() to build an EnumField.', self::class));
        }

        return array_merge(parent::getFormOptions(), ['class' => $this->enumClass]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        if ($value instanceof \BackedEnum) {
            $label = method_exists($value, 'label') ? $value->label() : $value->value;
            $escaped = htmlspecialchars((string) $label, ENT_QUOTES);

            return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
        }

        $escaped = htmlspecialchars((string) $value, ENT_QUOTES);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }
}
