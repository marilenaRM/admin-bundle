<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Component\Form\Extension\Core\Type\TimezoneType;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Timezones;

final class TimezoneField extends AbstractField
{
    private ?string $locale = null;

    /**
     * Override the locale used to render timezone names.
     * When not set, the current application locale is used (via \Locale::getDefault()).
     */
    public function withLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getFormType(): string
    {
        return TimezoneType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'input' => 'string',
            'intl' => true,
            'choice_translation_locale' => $this->locale ?? \Locale::getDefault(),
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $locale = $this->locale ?? \Locale::getDefault();

        try {
            $name = Timezones::getName((string) $value, $locale);
        } catch (MissingResourceException) {
            return htmlspecialchars((string) $value, ENT_QUOTES);
        }

        $escaped = htmlspecialchars($name, ENT_QUOTES);

        return $this->isBadge() ? $this->wrapWithBadge($escaped, $value) : $escaped;
    }
}
