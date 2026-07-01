<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\OrderStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-235: OrderResource::configureListWidgets() stats cards.
 */
final class OrderListWidgetsTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        static::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $em->getConnection();
        $conn->executeStatement('DROP SCHEMA IF EXISTS public CASCADE');
        $conn->executeStatement('CREATE SCHEMA public');
        $conn->executeStatement('GRANT ALL ON SCHEMA public TO PUBLIC');
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", "order", order_item RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testOrderListDisplaysStatsCards(): void
    {
        $user = $this->createAdminUser();

        $pending = $this->createOrder($user, OrderStatus::Pending);
        $this->createOrderItem($pending, quantity: 2, unitPrice: '10.00');

        $delivered = $this->createOrder($user, OrderStatus::Delivered);
        $this->createOrderItem($delivered, quantity: 1, unitPrice: '20.00');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('Total orders', $content);
        self::assertStringContainsString('Open orders', $content);
        self::assertStringContainsString('Average order total', $content);
        $this->assertSelectorCount(3, '[data-lumine-stats-card-value]');
        unset($crawler);
    }

    private function createAdminUser(string $email = 'admin@order-widgets-test.com'): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setName('Admin')
            ->setRoles(['ROLE_ADMIN']);
        $user->setPassword('$2y$13$fake-bcrypt-hash-for-tests');

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createOrder(User $customer, OrderStatus $status = OrderStatus::Pending): Order
    {
        $order = (new Order())->setCustomer($customer)->setStatus($status);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }

    private function createOrderItem(Order $order, int $quantity = 1, string $unitPrice = '10.00'): OrderItem
    {
        $item = (new OrderItem())
            ->setOrder($order)
            ->setQuantity($quantity)
            ->setUnitPrice($unitPrice);

        $this->em->persist($item);
        $this->em->flush();

        return $item;
    }
}
