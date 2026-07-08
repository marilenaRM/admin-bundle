<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Locales;

final class LocaleField extends AbstractField
{
    private ?string $locale = null;

    /**
     * Override the display locale used to render locale names (e.g. render
     * "French" vs "Français" for the same stored locale code).
     * When not set, the current application locale is used (via \Locale::getDefault()).
     */
    public function withLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getFormType(): string
    {
        return ChoiceType::class;
    }

    public function getFormOptions(): array
    {
        $locale = $this->locale ?? \Locale::getDefault();

        return array_merge(parent::getFormOptions(), [
            'choices' => array_flip(Locales::getNames($locale)),
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $locale = $this->locale ?? \Locale::getDefault();

        try {
            $name = Locales::getName((string) $value, $locale);
        } catch (MissingResourceException) {
            return htmlspecialchars((string) $value, ENT_QUOTES);
        }

        $escaped = htmlspecialchars($name, ENT_QUOTES);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }
}
