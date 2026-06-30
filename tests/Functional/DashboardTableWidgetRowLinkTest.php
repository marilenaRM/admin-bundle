<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-228: table widget rows must be clickable via lumine-row-link.
 */
final class DashboardTableWidgetRowLinkTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "order" RESTART IDENTITY CASCADE');
        $conn->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testRecentOrdersWidgetRowsHaveRowLinkController(): void
    {
        $user = $this->createAdminUser();
        $this->createOrder($user);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-row-link"]');
    }

    public function testRecentOrdersWidgetRowsHaveCorrectShowUrl(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString(
            sprintf('data-lumine-row-link-url-value="/admin/order/%d"', $order->getId()),
            $content,
        );
    }

    public function testRecentOrdersWidgetRowsHaveNoRowLinkWhenEmpty(): void
    {
        $user = $this->createAdminUser();

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('[data-controller="lumine-row-link"]');
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@row-link-test.com',
        array $roles = ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'],
    ): User {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createOrder(User $customer, OrderStatus $status = OrderStatus::Pending): Order
    {
        $order = (new Order())
            ->setCustomer($customer)
            ->setStatus($status);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }
}
