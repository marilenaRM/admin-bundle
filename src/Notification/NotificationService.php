<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Notification;

final class NotificationService
{
    public function __construct(
        private readonly NotificationStorageInterface $storage,
    ) {
    }

    public function push(string $message, string $type = 'info'): void
    {
        $this->storage->push(new Notification(
            id: 'n' . bin2hex(random_bytes(8)),
            message: $message,
            type: $type,
            createdAt: new \DateTimeImmutable(),
        ));
    }

    /**
     * @return list<NotificationInterface>
     */
    public function findAll(): array
    {
        return $this->storage->findAll();
    }

    public function countUnread(): int
    {
        return $this->storage->countUnread();
    }

    public function markAsRead(string $id): void
    {
        $this->storage->markAsRead($id);
    }

    public function markAllAsRead(): void
    {
        $this->storage->markAllAsRead();
    }

    public function clear(): void
    {
        $this->storage->clear();
    }
}
