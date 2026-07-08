<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\EventSubscriber;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\EventSubscriber\OrderCancellationNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Notification\Notification;
use Sensiolabs\LumineAdminBundle\Notification\NotificationService;
use Sensiolabs\LumineAdminBundle\Notification\NotificationStorageInterface;
use Sensiolabs\LumineAdminBundle\Notification\SessionNotificationStorage;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class OrderCancellationNotifierTest extends TestCase
{
    public function testPushesWarningNotificationWhenOrderIsCancelled(): void
    {
        $storage = $this->createMock(NotificationStorageInterface::class);
        $storage->expects(self::once())
            ->method('push')
            ->with(self::callback(static function (Notification $notification): bool {
                self::assertSame('warning', $notification->getType());
                self::assertStringContainsString('cancelled', $notification->getMessage());

                return true;
            }));

        $notifier = new OrderCancellationNotifier(new NotificationService($storage));

        $notifier->preUpdate($this->buildPreUpdateEventArgs(
            $this->buildOrder(),
            ['status' => [OrderStatus::Pending, OrderStatus::Cancelled]],
        ));
    }

    public function testDoesNothingWhenEntityIsNotAnOrder(): void
    {
        $storage = $this->createMock(NotificationStorageInterface::class);
        $storage->expects(self::never())->method('push');

        $notifier = new OrderCancellationNotifier(new NotificationService($storage));

        $notifier->preUpdate($this->buildPreUpdateEventArgs(
            new \stdClass(),
            ['status' => ['pending', 'cancelled']],
        ));
    }

    public function testDoesNothingWhenStatusFieldDidNotChange(): void
    {
        $storage = $this->createMock(NotificationStorageInterface::class);
        $storage->expects(self::never())->method('push');

        $notifier = new OrderCancellationNotifier(new NotificationService($storage));

        // A different field changed (e.g. cancelledReason on a subsequent edit);
        // "status" is absent from the changeset entirely.
        $notifier->preUpdate($this->buildPreUpdateEventArgs(
            $this->buildOrder(),
            ['cancelledReason' => [null, 'Customer request']],
        ));
    }

    public function testDoesNothingWhenNewStatusIsNotCancelled(): void
    {
        $storage = $this->createMock(NotificationStorageInterface::class);
        $storage->expects(self::never())->method('push');

        $notifier = new OrderCancellationNotifier(new NotificationService($storage));

        $notifier->preUpdate($this->buildPreUpdateEventArgs(
            $this->buildOrder(),
            ['status' => [OrderStatus::Pending, OrderStatus::Confirmed]],
        ));
    }

    /**
     * Idempotence guard: if the action (or an equivalent status-changing code
     * path) is replayed without an HTTP session available, the notification
     * push must be swallowed rather than let the exception bubble up and
     * fail the surrounding flush/transaction.
     */
    public function testSwallowsSessionNotFoundExceptionFromNotificationPush(): void
    {
        $storage = $this->createMock(NotificationStorageInterface::class);
        $storage->method('push')->willThrowException(new SessionNotFoundException());

        $notifier = new OrderCancellationNotifier(new NotificationService($storage));

        $notifier->preUpdate($this->buildPreUpdateEventArgs(
            $this->buildOrder(),
            ['status' => [OrderStatus::Pending, OrderStatus::Cancelled]],
        ));

        $this->addToAssertionCount(1); // No exception propagated — this line is reached.
    }

    /**
     * End-to-end through the real SessionNotificationStorage (in-memory
     * session, no HTTP kernel): confirms the notification bell counter
     * actually increments, not just that push() was called with the right
     * arguments.
     */
    public function testUnreadNotificationCountIncrementsThroughRealSessionStorage(): void
    {
        $requestStack = new RequestStack();
        $request = Request::create('/admin/order');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack->push($request);

        $storage = new SessionNotificationStorage($requestStack);
        $notificationService = new NotificationService($storage);

        self::assertSame(0, $notificationService->countUnread());

        $notifier = new OrderCancellationNotifier($notificationService);
        $notifier->preUpdate($this->buildPreUpdateEventArgs(
            $this->buildOrder(),
            ['status' => [OrderStatus::Pending, OrderStatus::Cancelled]],
        ));

        self::assertSame(1, $notificationService->countUnread());
        self::assertCount(1, $notificationService->findAll());
    }

    private function buildOrder(): Order
    {
        $order = new Order();

        $reflection = new \ReflectionProperty(Order::class, 'id');
        $reflection->setValue($order, 42);

        return $order;
    }

    /**
     * @param array<string, array{0: mixed, 1: mixed}> $changeSet
     */
    private function buildPreUpdateEventArgs(object $entity, array $changeSet): PreUpdateEventArgs
    {
        $em = $this->createMock(EntityManagerInterface::class);

        return new PreUpdateEventArgs($entity, $em, $changeSet);
    }
}
