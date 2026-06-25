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

final class DateSortDirectionTest extends WebTestCase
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
        $this->em->getConnection()->executeStatement(
            'TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_test_code_named_record RESTART IDENTITY CASCADE'
        );
        $this->em->clear();
    }

    public function testOrderListSortLinkForCreatedAtDefaultsToDesc(): void
    {
        $user = $this->createAdminUser();
        $this->createOrder($user);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();

        // The sort link for createdAt (a DateTimeField) should default to dir=DESC on first click.
        // href attributes encode & as &amp; in HTML, so we check the param directly.
        $sortLinks = $crawler->filterXPath('//thead//a[contains(@href, "sort=createdAt")]');
        $this->assertGreaterThan(0, $sortLinks->count(), 'Expected a sort link for createdAt in the table header');

        $href = $sortLinks->first()->attr('href');
        $this->assertStringContainsString('dir=DESC', $href, 'Expected first-click sort direction for DateTimeField to be DESC');
    }

    public function testOrderListSortLinkForCreatedAtTogglesAscWhenCurrentlyDesc(): void
    {
        $user = $this->createAdminUser();
        $this->createOrder($user);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/order?sort=createdAt&dir=DESC');

        $this->assertResponseIsSuccessful();

        // When already sorted DESC, next click should go ASC.
        $sortLinks = $crawler->filterXPath('//thead//a[contains(@href, "sort=createdAt")]');
        $this->assertGreaterThan(0, $sortLinks->count(), 'Expected a sort link for createdAt in the table header');

        $href = $sortLinks->first()->attr('href');
        $this->assertStringContainsString('dir=ASC', $href, 'Expected sort direction to toggle to ASC when currently DESC');
    }

    public function testOrderListTranslatesDateFieldLabel(): void
    {
        $user = $this->createAdminUser();
        $this->createOrder($user);

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();

        // The label 'order.field.date' should be translated to 'Date' (not shown as raw key)
        $this->assertSelectorTextNotContains('thead', 'order.field.date');
        $this->assertSelectorTextContains('thead', 'Date');
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@test.com',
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
        $order = (new Order())->setCustomer($customer)->setStatus($status);
        $this->em->persist($order);
        $this->em->flush();
        return $order;
    }
}
