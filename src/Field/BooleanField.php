<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Contracts\Translation\TranslatorInterface;

final class BooleanField extends AbstractField
{
    private ?TranslatorInterface $translator = null;

    public function withTranslator(TranslatorInterface $translator): static
    {
        $this->translator = $translator;
        return $this;
    }

    public function getFormType(): string
    {
        return CheckboxType::class;
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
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
