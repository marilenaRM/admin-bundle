<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Notification;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Notification\Notification;
use Sensiolabs\LumineAdminBundle\Notification\SessionNotificationStorage;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class SessionNotificationStorageTest extends TestCase
{
    private function createStorage(): SessionNotificationStorage
    {
        $session = new Session(new MockArraySessionStorage());
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($session);

        return new SessionNotificationStorage($requestStack);
    }

    public function testPushAndFindAll(): void
    {
        $storage = $this->createStorage();
        $storage->push(new Notification(id: 'n1', message: 'First', type: 'info'));
        $storage->push(new Notification(id: 'n2', message: 'Second', type: 'success'));

        $all = $storage->findAll();

        self::assertCount(2, $all);
        self::assertSame('n2', $all[0]->getId()); // newest first (unshift)
        self::assertSame('n1', $all[1]->getId());
    }

    public function testFindAllReturnsEmptyArrayByDefault(): void
    {
        $storage = $this->createStorage();

        self::assertSame([], $storage->findAll());
    }

    public function testCountUnread(): void
    {
        $storage = $this->createStorage();
        $storage->push(new Notification(id: 'n1', message: 'Msg 1', type: 'info'));
        $storage->push(new Notification(id: 'n2', message: 'Msg 2', type: 'info'));
        $storage->push(new Notification(id: 'n3', message: 'Msg 3', type: 'info'));

        // n3 is at index 0 (newest), mark it read
        $storage->markAsRead('n3');

        self::assertSame(2, $storage->countUnread());
    }

    public function testCountUnreadReturnsZeroByDefault(): void
    {
        $storage = $this->createStorage();

        self::assertSame(0, $storage->countUnread());
    }

    public function testMarkAsRead(): void
    {
        $storage = $this->createStorage();
        $storage->push(new Notification(id: 'n1', message: 'A', type: 'info'));
        $storage->push(new Notification(id: 'n2', message: 'B', type: 'info'));

        $storage->markAsRead('n1');

        $byId = [];
        foreach ($storage->findAll() as $n) {
            $byId[$n->getId()] = $n;
        }

        self::assertTrue($byId['n1']->isRead());
        self::assertFalse($byId['n2']->isRead());
    }

    public function testMarkAsReadOnUnknownIdDoesNothing(): void
    {
        $storage = $this->createStorage();
        $storage->push(new Notification(id: 'n1', message: 'A', type: 'info'));

        $storage->markAsRead('unknown');

        self::assertSame(1, $storage->countUnread());
    }

    public function testMarkAllAsRead(): void
    {
        $storage = $this->createStorage();
        $storage->push(new Notification(id: 'n1', message: 'A', type: 'info'));
        $storage->push(new Notification(id: 'n2', message: 'B', type: 'info'));

        $storage->markAllAsRead();

        foreach ($storage->findAll() as $n) {
            self::assertTrue($n->isRead());
        }
        self::assertSame(0, $storage->countUnread());
    }

    public function testMarkAllAsReadOnEmptyStorageDoesNothing(): void
    {
        $storage = $this->createStorage();
        $storage->markAllAsRead();

        self::assertSame([], $storage->findAll());
        self::assertSame(0, $storage->countUnread());
    }

    public function testClear(): void
    {
        $storage = $this->createStorage();
        $storage->push(new Notification(id: 'n1', message: 'A', type: 'info'));
        $storage->push(new Notification(id: 'n2', message: 'B', type: 'info'));

        $storage->clear();

        self::assertSame([], $storage->findAll());
        self::assertSame(0, $storage->countUnread());
    }

    public function testPushPreservesNotificationFields(): void
    {
        $storage = $this->createStorage();
        $at = new \DateTimeImmutable('2026-01-15T10:00:00+00:00');
        $storage->push(new Notification(id: 'n1', message: 'Hello', type: 'warning', createdAt: $at, read: false));

        $all = $storage->findAll();
        $n = $all[0];

        self::assertSame('n1', $n->getId());
        self::assertSame('Hello', $n->getMessage());
        self::assertSame('warning', $n->getType());
        self::assertSame($at->format(\DateTimeInterface::ATOM), $n->getCreatedAt()->format(\DateTimeInterface::ATOM));
        self::assertFalse($n->isRead());
    }

    public function testPushEnforcesMaxFiftyEntries(): void
    {
        $storage = $this->createStorage();

        for ($i = 1; $i <= 55; $i++) {
            $storage->push(new Notification(id: 'n' . $i, message: 'Msg ' . $i, type: 'info'));
        }

        self::assertCount(50, $storage->findAll());
        // Oldest entries (n1..n5) should have been dropped
        $ids = array_map(static fn ($n) => $n->getId(), $storage->findAll());
        self::assertNotContains('n1', $ids);
        self::assertContains('n55', $ids);
    }
}
