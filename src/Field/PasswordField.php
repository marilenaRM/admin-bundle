<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\PasswordType;
use Sensiolabs\LumineAdminBundle\Form\Type\RepeatedPasswordType;

final class PasswordField extends AbstractField
{
    private bool $withConfirmation = false;
    private ?\Closure $hashCallback = null;

    public static function make(string $name): static
    {
        return static::new($name);
    }

    public function withConfirmation(): static
    {
        $this->withConfirmation = true;

        return $this;
    }

    public function hashOnSave(\Closure $callback): static
    {
        $this->hashCallback = $callback;

        return $this;
    }

    public function getFormType(): string
    {
        return $this->withConfirmation ? RepeatedPasswordType::class : PasswordType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'hash_callback' => $this->hashCallback,
            'empty_data' => '',
        ]);
    }

    public function renderValue(mixed $value): string
    {
        return '—';
    }

    public function renderDetailValue(mixed $value): string
    {
        return '••••••';
    }
}
