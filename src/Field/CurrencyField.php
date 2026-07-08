<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Intl\Currencies;
use Symfony\Component\Intl\Exception\MissingResourceException;

final class CurrencyField extends AbstractField
{
    private const array DISPLAY_FORMATS = ['code', 'name', 'symbol'];

    private ?string $locale = null;
    private string $displayFormat = 'name';

    /**
     * Override the locale used to render currency names/symbols.
     * When not set, the current application locale is used (via \Locale::getDefault()).
     */
    public function withLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function withDisplayFormat(string $format): static
    {
        if (!in_array($format, self::DISPLAY_FORMATS, true)) {
            throw new \InvalidArgumentException(sprintf('Invalid display format "%s", expected one of: code, name, symbol.', $format));
        }

        $this->displayFormat = $format;

        return $this;
    }

    public function getDisplayFormat(): string
    {
        return $this->displayFormat;
    }

    public function getFormType(): string
    {
        return ChoiceType::class;
    }

    public function getFormOptions(): array
    {
        $locale = $this->locale ?? \Locale::getDefault();

        return array_merge(parent::getFormOptions(), [
            'choices' => array_flip(Currencies::getNames($locale)),
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $locale = $this->locale ?? \Locale::getDefault();
        $code = (string) $value;

        try {
            $display = match ($this->displayFormat) {
                'code' => $code,
                'symbol' => Currencies::getSymbol($code, $locale),
                'name' => Currencies::getName($code, $locale),
            };
        } catch (MissingResourceException) {
            return htmlspecialchars($code, ENT_QUOTES);
        }

        $escaped = htmlspecialchars($display, ENT_QUOTES);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }
}
