<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Contracts\Translation\TranslatorInterface;

final class BooleanField extends AbstractField
{
    private ?TranslatorInterface $translator = null;
    private bool $switch = false;

    public function withTranslator(TranslatorInterface $translator): static
    {
        $this->translator = $translator;
        return $this;
    }

    public function withSwitch(): static
    {
        $this->switch = true;
        return $this;
    }

    public function isSwitch(): bool
    {
        return $this->switch;
    }

    public function getFormType(): string
    {
        return CheckboxType::class;
    }

    public function getFormOptions(): array
    {
        $opts = parent::getFormOptions();

        if ($this->switch) {
            $opts['attr'] = array_merge($opts['attr'] ?? [], ['data-lumine-switch' => '1']);
        }

        return $opts;
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        if ($this->switch) {
            $ariaLabel = '';
            if ($this->translator !== null) {
                $ariaLabel = $this->translator->trans(
                    $value ? 'boolean.switch_on' : 'boolean.switch_off',
                    [],
                    'LumineAdminBundle',
                );
            }
            $ariaChecked = $value ? 'true' : 'false';
            $escapedLabel = htmlspecialchars($ariaLabel, ENT_QUOTES);
            $onClass = $value
                ? 'bg-indigo-600'
                : 'bg-gray-200';
            $translateClass = $value
                ? 'translate-x-5'
                : 'translate-x-0';

            return sprintf(
                '<span role="switch" aria-checked="%s" aria-label="%s" class="relative inline-flex h-6 w-11 shrink-0 cursor-default rounded-full %s transition-colors duration-200">'
                . '<span class="pointer-events-none inline-block h-5 w-5 translate-y-0.5 mx-0.5 rounded-full bg-white shadow transform transition duration-200 %s"></span>'
                . '</span>',
                $ariaChecked,
                $escapedLabel,
                $onClass,
                $translateClass,
            );
        }

        $label = $this->translator !== null
            ? $this->translator->trans($value ? 'filter.yes' : 'filter.no', [], 'LumineAdminBundle')
            : ($value ? 'Oui' : 'Non');
        $escaped = htmlspecialchars($label, ENT_QUOTES);

        if ($this->isBadge()) {
            return $this->wrapWithBadge($escaped, $value ? '1' : '0');
        }

        if ($value) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">' . $escaped . '</span>';
        }

        return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">' . $escaped . '</span>';
    }
}
