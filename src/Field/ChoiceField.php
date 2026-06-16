<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ChoiceField extends AbstractField
{
    /** @var array<string, string|int|bool> */
    private array $choices = [];
    private bool $expanded = false;
    private bool $multiple = false;
    private ?TranslatorInterface $translator = null;

    public function withTranslator(TranslatorInterface $translator): static
    {
        $this->translator = $translator;

        return $this;
    }

    /** @param array<string, string|int|bool> $choices */
    public function setChoices(array $choices): static
    {
        $this->choices = $choices;

        return $this;
    }

    public function expanded(bool $expanded = true): static
    {
        $this->expanded = $expanded;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    public function getFormType(): string
    {
        return ChoiceType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'choices' => $this->choices,
            'expanded' => $this->expanded,
            'multiple' => $this->multiple,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        if (is_array($value) || $value instanceof \Traversable) {
            $items = is_array($value) ? $value : iterator_to_array($value, false);
            if ($items === []) {
                return '<span class="text-gray-400">—</span>';
            }
            $separator = $this->isBadge() ? ' ' : ', ';
            $rendered = array_map(fn (mixed $v): string => $this->renderSingleChoice($v), $items);

            return implode($separator, $rendered);
        }

        return $this->renderSingleChoice($value);
    }

    private function renderSingleChoice(mixed $value): string
    {
        $escaped = $this->resolveLabel($value);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }

    private function resolveLabel(mixed $value): string
    {
        $label = array_search($value, $this->choices, strict: true);
        if ($label === false) {
            return htmlspecialchars((string) $value, ENT_QUOTES);
        }

        $translated = $this->translator !== null ? $this->translator->trans((string) $label) : (string) $label;

        return htmlspecialchars($translated, ENT_QUOTES);
    }
}
