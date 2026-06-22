<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Notification;

interface NotificationStorageInterface
{
    public function push(NotificationInterface $notification): void;

    /**
     * @return list<NotificationInterface>
     */
    public function findAll(): array;

    public function countUnread(): int;

    public function markAsRead(string $id): void;

    public function markAllAsRead(): void;

    public function clear(): void;
}
