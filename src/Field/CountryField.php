<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Intl\Exception\MissingResourceException;

final class CountryField extends AbstractField
{
    private ?string $locale = null;
    private bool $withFlag = false;

    /**
     * Override the locale used to render country names.
     * When not set, the current application locale is used (via \Locale::getDefault()).
     */
    public function withLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function withFlag(bool $withFlag = true): static
    {
        $this->withFlag = $withFlag;

        return $this;
    }

    public function hasFlag(): bool
    {
        return $this->withFlag;
    }

    public function getFormType(): string
    {
        return ChoiceType::class;
    }

    public function getFormOptions(): array
    {
        $locale = $this->locale ?? \Locale::getDefault();

        return array_merge(parent::getFormOptions(), [
            'choices' => array_flip(Countries::getNames($locale)),
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $locale = $this->locale ?? \Locale::getDefault();

        try {
            $name = Countries::getName((string) $value, $locale);
        } catch (MissingResourceException) {
            return htmlspecialchars((string) $value, ENT_QUOTES);
        }

        $flag = $this->withFlag ? $this->countryCodeToFlagEmoji((string) $value) . ' ' : '';
        $escaped = $flag . htmlspecialchars($name, ENT_QUOTES);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }

    private function countryCodeToFlagEmoji(string $countryCode): string
    {
        $countryCode = strtoupper($countryCode);
        if (!preg_match('/^[A-Z]{2}$/', $countryCode)) {
            return '';
        }

        // Regional Indicator Symbol Letters: U+1F1E6 = 'A', offset by ASCII 'A' = 65
        $chars = array_map(
            static fn (string $c): string => mb_chr(0x1F1E6 + (ord($c) - 65), 'UTF-8'),
            str_split($countryCode),
        );

        return implode('', $chars);
    }
}
