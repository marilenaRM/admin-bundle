<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Admin;

use App\Admin\OrderResource;
use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;

final class OrderResourceCancelActionTest extends TestCase
{
    public function testCancelOrderActionHasBadgeWithYellowColor(): void
    {
        $resource = new OrderResource();

        $cancelOrder = $resource->configureModalActions()->get('cancelOrder');

        self::assertTrue($cancelOrder->hasBadge());
        self::assertSame('yellow', $cancelOrder->resolveBadgeColor());
    }

    public function testShowcasedFeaturesIncludeActionLifecycleAndNotifications(): void
    {
        $resource = new OrderResource();

        $keys = array_column($resource->getShowcasedFeatures(), 'key');

        self::assertContains('action_lifecycle', $keys);
        self::assertContains('notifications', $keys);
    }

    public function testExecutingCancelOrderRunsBeforeAndAfterHooksAndCancelsTheOrder(): void
    {
        $resource = new OrderResource();

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly(2))
            ->method('info')
            ->with(self::stringContains('Order #{id}'), self::equalTo(['id' => 7]));
        $resource->setLogger($logger);

        $customer = new User();
        $order = new Order();
        $order->setCustomer($customer);
        $reflection = new \ReflectionProperty(Order::class, 'id');
        $reflection->setValue($order, 7);

        $dataProvider = $this->createMock(DataProviderInterface::class);

        $cancelOrder = $resource->configureModalActions()->get('cancelOrder');
        $cancelOrder->execute($order, ['reason' => 'Customer request'], $dataProvider);

        self::assertSame(OrderStatus::Cancelled, $order->getStatus());
        self::assertSame('Customer request', $order->getCancelledReason());
    }

    /**
     * `after()` re-checks the record status defensively instead of assuming
     * the handler always succeeds — this test documents that replaying the
     * action on an already-cancelled order never logs a second "cancelled"
     * confirmation, since the domain guard (Order::cancel()) rejects the
     * replay before the hook chain reaches `after()`.
     */
    public function testReplayingCancelOnAnAlreadyCancelledOrderThrowsAndSkipsAfterHook(): void
    {
        $resource = new OrderResource();

        $logger = $this->createMock(LoggerInterface::class);
        // Only the before() hook logs — cancel() throws before the handler
        // completes, so after() must never run for the replay.
        $logger->expects(self::once())->method('info');
        $resource->setLogger($logger);

        $customer = new User();
        $order = new Order();
        $order->setCustomer($customer);
        $order->cancel('Initial cancellation');

        $dataProvider = $this->createMock(DataProviderInterface::class);

        $cancelOrder = $resource->configureModalActions()->get('cancelOrder');

        $this->expectException(\LogicException::class);

        try {
            $cancelOrder->execute($order, ['reason' => 'Replayed cancellation'], $dataProvider);
        } finally {
            // The reason from the failed replay must not overwrite the original.
            self::assertSame('Initial cancellation', $order->getCancelledReason());
        }
    }
}
