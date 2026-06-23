<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\MoneyType;

final class MoneyField extends AbstractField
{
    use SummarizableFieldTrait;

    private const array SYMBOLS = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'CHF' => 'CHF'];

    /**
     * Decimal and thousands separators for common locales.
     * Key: primary language tag (e.g. "fr", "de").
     * Value: [decimal, thousands].
     */
    private const array LOCALE_SEPARATORS = [
        // Comma decimal, narrow no-break space thousands (typographic French style)
        'fr' => [',', "\u{202F}"],
        // Comma decimal, non-breaking space thousands
        'hu' => [',', "\u{00A0}"],
        'pl' => [',', "\u{00A0}"],
        'ru' => [',', "\u{00A0}"],
        'sv' => [',', "\u{00A0}"],
        'fi' => [',', "\u{00A0}"],
        'nb' => [',', "\u{00A0}"],
        'cs' => [',', "\u{00A0}"],
        'sk' => [',', "\u{00A0}"],
        'bg' => [',', "\u{00A0}"],
        // Comma decimal, dot thousands
        'de' => [',', '.'],
        'nl' => [',', '.'],
        'es' => [',', '.'],
        'it' => [',', '.'],
        'pt' => [',', '.'],
        'el' => [',', '.'],
        'ro' => [',', '.'],
        'tr' => [',', '.'],
        'hr' => [',', '.'],
        'da' => [',', '.'],
        // Default (en, ja, zh, ko, …): dot decimal, comma thousands
    ];

    private string $currency = 'EUR';
    private ?string $locale = null;
    private ?string $decimalSeparator = null;
    private ?string $thousandsSeparator = null;

    public function setCurrency(string $currency): static
    {
        $this->currency = strtoupper($currency);

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Override the locale used for number formatting.
     * When not set, the current application locale is used (via \Locale::getDefault()).
     */
    public function withLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /**
     * Override the decimal separator character.
     * When not set, the separator is derived from the locale.
     */
    public function withDecimalSeparator(string $separator): static
    {
        $this->decimalSeparator = $separator;

        return $this;
    }

    /**
     * Override the thousands separator character.
     * When not set, the separator is derived from the locale.
     */
    public function withThousandsSeparator(string $separator): static
    {
        $this->thousandsSeparator = $separator;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function getFormType(): string
    {
        return MoneyType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'currency' => $this->currency,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        [$decSep, $thouSep] = $this->resolveSeparators();

        $formatted = number_format((float) $value, 2, $decSep, $thouSep);

        // Convert any whitespace-based thousands separator to HTML non-breaking space
        if ($thouSep === ' ' || $thouSep === "\u{00A0}" || $thouSep === "\u{202F}") {
            $formatted = str_replace($thouSep, '&nbsp;', $formatted);
        }

        $symbol = htmlspecialchars(self::SYMBOLS[$this->currency] ?? $this->currency, ENT_QUOTES);
        $label  = $formatted . '&nbsp;' . $symbol;

        if ($this->isBadge()) {
            return $this->wrapWithBadge($label, $value);
        }

        return sprintf('<span class="font-mono">%s</span>', $label);
    }

    /**
     * @return array{string, string} [decimalSeparator, thousandsSeparator]
     */
    private function resolveSeparators(): array
    {
        if ($this->decimalSeparator !== null && $this->thousandsSeparator !== null) {
            return [$this->decimalSeparator, $this->thousandsSeparator];
        }

        $locale = $this->locale ?? \Locale::getDefault();
        $lang   = \Locale::getPrimaryLanguage($locale) ?? 'en';

        [$dec, $thou] = self::LOCALE_SEPARATORS[$lang] ?? ['.', ','];

        return [
            $this->decimalSeparator ?? $dec,
            $this->thousandsSeparator ?? $thou,
        ];
    }
}
