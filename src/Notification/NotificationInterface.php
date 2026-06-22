<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Notification;

interface NotificationInterface
{
    public function getId(): string;

    public function getMessage(): string;

    public function getType(): string;

    public function getCreatedAt(): \DateTimeImmutable;

    public function isRead(): bool;

    public function withRead(bool $read): static;
}
