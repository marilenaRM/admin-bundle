<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;

trait BadgeCapableTrait
{
    private int|\Closure|null $badgeValue = null;
    private string $badgeColor = 'gray';

    public function withBadge(int|callable $value): static
    {
        if (\is_int($value)) {
            $this->badgeValue = $value;
        } else {
            $this->badgeValue = $value(...);
        }

        return $this;
    }

    public function withBadgeColor(string $color): static
    {
        $this->badgeColor = $color;

        return $this;
    }

    public function resolveBadge(DataProviderInterface $dataProvider): int
    {
        if ($this->badgeValue === null) {
            return 0;
        }

        if (\is_int($this->badgeValue)) {
            return $this->badgeValue;
        }

        try {
            return (int) ($this->badgeValue)($dataProvider);
        } catch (\Throwable) {
            return 0;
        }
    }

    public function resolveBadgeColor(): string
    {
        return $this->badgeColor;
    }

    public function hasBadge(): bool
    {
        return $this->badgeValue !== null;
    }
}
