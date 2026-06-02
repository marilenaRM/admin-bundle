<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\MoneyType;

final class MoneyField extends AbstractField
{
    private const array SYMBOLS = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'CHF' => 'CHF'];

    private string $currency = 'EUR';

    public function setCurrency(string $currency): static
    {
        $this->currency = strtoupper($currency);

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getFormType(): string
    {
        return MoneyType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'currency' => $this->currency,
            'input' => 'string',
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        $amount = str_replace(' ', '&nbsp;', number_format((float) $value, 2, ',', ' '));
        $symbol = htmlspecialchars(self::SYMBOLS[$this->currency] ?? $this->currency, ENT_QUOTES);
        $label  = $amount . '&nbsp;' . $symbol;

        if ($this->isBadge()) {
            return $this->wrapWithBadge($label, $value);
        }

        return sprintf('<span class="font-mono">%s</span>', $label);
    }
}
