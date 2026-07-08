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

final class ActionGroupSplitButtonTest extends WebTestCase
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

    public function testSplitButtonRendersPrimaryActionOutsideDropdown(): void
    {
        $customer = $this->createAdminUser('Customer', 'split.customer1@test.com');
        $order = $this->createOrder($customer, OrderStatus::Pending);
        $this->client->loginUser($this->createAdminUser('Super Admin', 'split.super1@test.com'));

        $crawler = $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();

        $splitButton = $crawler->filter('div.relative.inline-flex.rounded-md.shadow-sm')->first();
        $this->assertGreaterThan(0, $splitButton->count(), 'Split-button wrapper should be rendered for an authorized, cancellable order.');

        $primaryButton = $splitButton->filter('button[data-action="click->lumine-modal-action#open"]')->first();
        $this->assertGreaterThan(0, $primaryButton->count(), 'Primary action should render as a ModalAction-triggering button.');
        $this->assertStringContainsString(
            sprintf('/admin/order/%d/modal/cancelOrder', $order->getId()),
            (string) $primaryButton->attr('data-lumine-modal-action-url-param'),
        );

        // The primary button must live outside the caret's menu.
        $this->assertSame(0, $splitButton->filter('ul[role="menu"] button[data-lumine-modal-action-url-param*="cancelOrder"]')->count());
    }

    public function testCaretOpensMenuAndHasAriaAttributes(): void
    {
        $customer = $this->createAdminUser('Customer', 'split.customer2@test.com');
        $this->createOrder($customer, OrderStatus::Pending);
        $this->client->loginUser($this->createAdminUser('Super Admin', 'split.super2@test.com'));

        $crawler = $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();

        $splitButton = $crawler->filter('div.relative.inline-flex.rounded-md.shadow-sm')->first();
        $caret = $splitButton->filter('button[data-lumine-dropdown-target="trigger"]')->first();

        $this->assertGreaterThan(0, $caret->count());
        $this->assertSame('menu', $caret->attr('aria-haspopup'));
        $this->assertSame('false', $caret->attr('aria-expanded'));
        $this->assertStringContainsString('lumine-dropdown#toggle', (string) $caret->attr('data-action'));
    }

    public function testPrimaryButtonDoesNotCarryToggleAction(): void
    {
        $customer = $this->createAdminUser('Customer', 'split.customer3@test.com');
        $this->createOrder($customer, OrderStatus::Pending);
        $this->client->loginUser($this->createAdminUser('Super Admin', 'split.super3@test.com'));

        $crawler = $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();

        $splitButton = $crawler->filter('div.relative.inline-flex.rounded-md.shadow-sm')->first();
        $primaryButton = $splitButton->filter('button[data-action="click->lumine-modal-action#open"]')->first();

        $this->assertGreaterThan(0, $primaryButton->count());
        $this->assertStringNotContainsString('lumine-dropdown#toggle', (string) $primaryButton->attr('data-action'));
        $this->assertNull($primaryButton->attr('data-lumine-dropdown-target'));
    }

    public function testCaretMenuContainsRemainingItemsOnly(): void
    {
        $customer = $this->createAdminUser('Customer', 'split.customer4@test.com');
        $this->createOrder($customer, OrderStatus::Pending);
        $this->client->loginUser($this->createAdminUser('Super Admin', 'split.super4@test.com'));

        $crawler = $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();

        $splitButton = $crawler->filter('div.relative.inline-flex.rounded-md.shadow-sm')->first();
        $menu = $splitButton->filter('ul[role="menu"]')->first();

        $this->assertGreaterThan(0, $menu->filter('[role="menuitem"]')->count());
        $this->assertStringContainsString('View invoice', $menu->text());
        $this->assertStringNotContainsString('Cancel order', $menu->text());
    }

    public function testUnauthorizedPrimaryFallsBackToFullDropdown(): void
    {
        $customer = $this->createAdminUser('Customer', 'split.customer5@test.com');
        $this->createOrder($customer, OrderStatus::Pending);
        $this->client->loginUser($this->createAdminUser('Plain Admin', 'split.plainadmin@test.com', ['ROLE_ADMIN']));

        $crawler = $this->client->request('GET', '/admin/order');
        $this->assertResponseIsSuccessful();

        // No split-button wrapper: an unauthorized primary must degrade to a regular dropdown.
        $this->assertSame(0, $crawler->filter('div.relative.inline-flex.rounded-md.shadow-sm')->count());

        $dropdown = $crawler->filter('[data-controller="lumine-dropdown"]')->first();
        $this->assertGreaterThan(0, $dropdown->count(), 'Group should still render as a full dropdown since viewInvoice remains visible.');
        $this->assertGreaterThan(0, $dropdown->filter('ul[role="menu"] [role="menuitem"]')->count());
        $this->assertStringContainsString('View invoice', (string) $this->client->getResponse()->getContent());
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
