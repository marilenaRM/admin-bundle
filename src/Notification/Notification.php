<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Notification;

final readonly class Notification implements NotificationInterface
{
    public function __construct(
        private string $id,
        private string $message,
        private string $type = 'info',
        private \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
        private bool $read = false,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isRead(): bool
    {
        return $this->read;
    }

    public function withRead(bool $read): static
    {
        return new static(
            id: $this->id,
            message: $this->message,
            type: $this->type,
            createdAt: $this->createdAt,
            read: $read,
        );
    }
}
