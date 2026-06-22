<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Doctrine\ORM\EntityManagerInterface;

interface BadgeCapableInterface
{
    public function withBadge(int|callable $value): static;

    public function withBadgeColor(string $color): static;

    public function resolveBadge(EntityManagerInterface $em): int;

    public function resolveBadgeColor(): string;

    public function hasBadge(): bool;
}
