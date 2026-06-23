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

final class AdminControllerReplicateTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testReplicateCreatesNewRecord(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $id = $order->getId();

        $this->client->loginUser($user);

        // Retrieve CSRF token from edit page
        $crawler = $this->client->request('GET', '/admin/order/' . $id . '/edit');
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('form[action*="/replicate"] input[name="_token"]')->attr('value');
        $this->assertNotEmpty($token);

        $this->client->request('POST', '/admin/order/' . $id . '/replicate', ['_token' => $token]);

        $this->em->clear();
        $orders = $this->em->getRepository(Order::class)->findAll();
        $this->assertCount(2, $orders);

        $ids = array_map(fn (Order $o) => $o->getId(), $orders);
        $this->assertContains($id, $ids);
        $cloneIds = array_values(array_filter($ids, fn (int $i) => $i !== $id));
        $this->assertCount(1, $cloneIds);
        $this->assertNotSame($id, $cloneIds[0]);
    }

    public function testReplicateRedirectsToCloneEdit(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $id = $order->getId();

        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/admin/order/' . $id . '/edit');
        $this->assertResponseIsSuccessful();

        $token = $crawler->filter('form[action*="/replicate"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/order/' . $id . '/replicate', ['_token' => $token]);
        $response = $this->client->getResponse();

        $this->assertTrue($response->isRedirect());
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('/admin/order/', (string) $location);
        $this->assertStringContainsString('/edit', (string) $location);
        $this->assertStringNotContainsString('/admin/order/' . $id . '/edit', (string) $location);
    }

    public function testReplicateRequiresValidCsrf(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $id = $order->getId();

        $this->client->loginUser($user);

        $this->client->request('POST', '/admin/order/' . $id . '/replicate', ['_token' => 'bad-token']);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testReplicateRequiresActionConfigured(): void
    {
        $user = $this->createAdminUser();
        $product = $this->createProduct();

        $this->client->loginUser($user);

        $this->client->request('POST', '/admin/product/' . $product->getId() . '/replicate', ['_token' => 'whatever']);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testReplicateButtonAppearsOnEditPage(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);

        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/order/' . $order->getId() . '/edit');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form[action*="/replicate"]');
    }

    // --- Helpers ---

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

    private function createProduct(string $name = 'Test Product', string $price = '9.99', bool $inStock = true): \App\Entity\Product
    {
        $product = (new \App\Entity\Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock($inStock);
        $this->em->persist($product);
        $this->em->flush();
        return $product;
    }
}
