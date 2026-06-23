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

final class RepeaterFieldFunctionalTest extends WebTestCase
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

    public function testOrderEditRendersRepeaterTable(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $this->createOrderItem($order, quantity: 2, unitPrice: '10.00');
        $orderId = $order->getId();
        $this->em->clear();

        $this->client->loginUser($user);
        $this->client->request('GET', "/admin/order/{$orderId}/edit");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-repeater"]');
        $this->assertSelectorExists('tbody[data-lumine-repeater-target="rows"]');
        $this->assertSelectorCount(1, 'tbody[data-lumine-repeater-target="rows"] tr');
    }

    public function testOrderEditUpdatesExistingItem(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $item = $this->createOrderItem($order, quantity: 1, unitPrice: '10.00');
        $orderId = $order->getId();
        $itemId = $item->getId();
        $this->em->clear();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', "/admin/order/{$orderId}/edit");
        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('button[name="_redirect"][value="list"]')->form([
            'form[items][0][quantity]' => '5',
            'form[items][0][unitPrice]' => '20.00',
        ]);
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/order');

        $this->em->clear();
        $updated = $this->em->getRepository(OrderItem::class)->find($itemId);
        self::assertNotNull($updated);
        self::assertSame(5, $updated->getQuantity());
        self::assertSame('20.00', $updated->getUnitPrice());
    }

    public function testOrderEditAddsNewItem(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $orderId = $order->getId();
        $this->em->clear();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', "/admin/order/{$orderId}/edit");
        $this->assertResponseIsSuccessful();

        // CollectionType allow_add=true accepts new indices even when none exist in the HTML.
        // Use direct POST with CSRF token retrieved from the rendered form.
        $csrfToken = $crawler->filter('input[name="form[_token]"]')->attr('value');
        $this->client->request('POST', "/admin/order/{$orderId}/edit", [
            '_redirect' => 'list',
            'form' => [
                'customer' => (string) $user->getId(),
                'status' => 'pending',
                'items' => [
                    0 => ['quantity' => '3', 'unitPrice' => '15.00'],
                ],
                '_token' => $csrfToken,
            ],
        ]);
        $this->assertResponseRedirects('/admin/order');

        $this->em->clear();
        $items = $this->em->getRepository(OrderItem::class)->findBy(['order' => $orderId]);
        self::assertCount(1, $items);
        self::assertSame(3, $items[0]->getQuantity());
    }

    public function testOrderEditRemovesItemViaOrphanRemoval(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $this->createOrderItem($order, quantity: 1, unitPrice: '10.00');
        $item2 = $this->createOrderItem($order, quantity: 2, unitPrice: '5.00');
        $orderId = $order->getId();
        $item2Id = $item2->getId();
        $this->em->clear();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', "/admin/order/{$orderId}/edit");
        $this->assertResponseIsSuccessful();

        // Submitting only index 0 (omitting index 1) triggers orphanRemoval on item2.
        // Use direct POST because DomCrawler would include all rendered rows automatically.
        $csrfToken = $crawler->filter('input[name="form[_token]"]')->attr('value');
        $this->client->request('POST', "/admin/order/{$orderId}/edit", [
            '_redirect' => 'list',
            'form' => [
                'customer' => (string) $user->getId(),
                'status' => 'pending',
                'items' => [
                    0 => ['quantity' => '1', 'unitPrice' => '10.00'],
                ],
                '_token' => $csrfToken,
            ],
        ]);
        $this->assertResponseRedirects('/admin/order');

        $this->em->clear();
        $items = $this->em->getRepository(OrderItem::class)->findBy(['order' => $orderId]);
        self::assertCount(1, $items);
        self::assertNull($this->em->getRepository(OrderItem::class)->find($item2Id));
    }

    public function testOrderEditShowsValidationErrorForInvalidQuantity(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder($user);
        $this->createOrderItem($order, quantity: 1, unitPrice: '10.00');
        $orderId = $order->getId();
        $this->em->clear();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', "/admin/order/{$orderId}/edit");
        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('button[name="_redirect"][value="list"]')->form([
            'form[items][0][quantity]' => '0',
            'form[items][0][unitPrice]' => '10.00',
        ]);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);
    }

    private function createAdminUser(string $email = 'admin@example.com'): User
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
