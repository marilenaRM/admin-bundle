<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Notification;

use Symfony\Component\HttpFoundation\RequestStack;

final class SessionNotificationStorage implements NotificationStorageInterface
{
    public const SESSION_KEY = 'lumine_admin.notifications';

    private const MAX_ENTRIES = 50;

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    public function push(NotificationInterface $notification): void
    {
        $entries = $this->loadEntries();

        array_unshift($entries, $this->serialize($notification));

        if (\count($entries) > self::MAX_ENTRIES) {
            $entries = \array_slice($entries, 0, self::MAX_ENTRIES);
        }

        $this->saveEntries($entries);
    }

    /**
     * @return list<NotificationInterface>
     */
    public function findAll(): array
    {
        return array_map(
            fn (array $entry): NotificationInterface => $this->deserialize($entry),
            $this->loadEntries(),
        );
    }

    public function countUnread(): int
    {
        return \count(array_filter(
            $this->loadEntries(),
            static fn (array $entry): bool => false === $entry['read'],
        ));
    }

    public function markAsRead(string $id): void
    {
        $entries = $this->loadEntries();

        foreach ($entries as &$entry) {
            if ($entry['id'] === $id) {
                $entry['read'] = true;
                break;
            }
        }
        unset($entry);

        $this->saveEntries($entries);
    }

    public function markAllAsRead(): void
    {
        $entries = $this->loadEntries();

        foreach ($entries as &$entry) {
            $entry['read'] = true;
        }
        unset($entry);

        $this->saveEntries($entries);
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    /**
     * @return array{id: string, message: string, type: string, createdAt: string, read: bool}
     */
    private function serialize(NotificationInterface $notification): array
    {
        return [
            'id' => $notification->getId(),
            'message' => $notification->getMessage(),
            'type' => $notification->getType(),
            'createdAt' => $notification->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'read' => $notification->isRead(),
        ];
    }

    private function deserialize(array $entry): NotificationInterface
    {
        return new Notification(
            id: $entry['id'],
            message: $entry['message'],
            type: $entry['type'],
            createdAt: new \DateTimeImmutable($entry['createdAt']),
            read: (bool) $entry['read'],
        );
    }

    /**
     * @return list<array{id: string, message: string, type: string, createdAt: string, read: bool}>
     */
    private function loadEntries(): array
    {
        /** @var list<array{id: string, message: string, type: string, createdAt: string, read: bool}> */
        return $this->requestStack->getSession()->get(self::SESSION_KEY, []);
    }

    /**
     * @param list<array{id: string, message: string, type: string, createdAt: string, read: bool}> $entries
     */
    private function saveEntries(array $entries): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $entries);
    }
}
