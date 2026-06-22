<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

trait CopyableFieldTrait
{
    private bool $copyable = false;
    private ?string $copyValueOverride = null;

    public function copyable(): static
    {
        $this->copyable = true;

        return $this;
    }

    public function withCopyValue(string $value): static
    {
        $this->copyValueOverride = $value;
        $this->copyable = true;

        return $this;
    }

    public function isCopyable(): bool
    {
        return $this->copyable;
    }

    public function getCopyValue(mixed $rawValue): string
    {
        if ($this->copyValueOverride !== null) {
            return $this->copyValueOverride;
        }

        if ($rawValue === null) {
            return '';
        }

        return (string) $rawValue;
    }
}
