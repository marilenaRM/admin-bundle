<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-246 — demonstrate CreateAction::withShortcut() and
 * ExportAction::withTooltip() on the ProductResource / OrderResource list toolbar.
 * Also covers BKL-273 — ModalAction::withTooltip() on the OrderResource cancel action.
 */
final class ActionShortcutTooltipTest extends WebTestCase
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
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE "user", product RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    private function createOrder(User $customer): Order
    {
        $order = (new Order())->setCustomer($customer);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }

    private function createProduct(string $name = 'Tooltip Product', string $price = '9.99'): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock(true);
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    public function testOrderListCreateActionExposesKeyboardShortcut(): void
    {
        $this->client->loginUser($this->createUser('order-shortcut@test.com'));
        $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-controller="lumine-shortcuts"]');
        $this->assertSelectorExists('a[data-lumine-shortcuts-target="trigger"][data-lumine-shortcuts-key="alt+n"]');
    }

    public function testOrderListExportActionRendersTranslatedTooltip(): void
    {
        $this->client->loginUser($this->createUser('order-tooltip@test.com'));
        $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[title="Download the filtered order list"]');
    }

    public function testOrderListCancelModalActionRendersTranslatedTooltip(): void
    {
        $admin = $this->createUser('order-modal-tooltip@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $this->createOrder($admin);
        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('button[title="Cancel this order and record the reason"]');
    }

    public function testOrderListActionGroupItemRendersTranslatedTooltip(): void
    {
        $admin = $this->createUser('order-group-tooltip@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
        $this->createOrder($admin);
        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/order');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[title="View the invoice for this order"]');
        $this->assertSelectorNotExists('a[title="order.action.view_invoice_tooltip"]');
    }

    public function testProductListRowActionRendersTranslatedTooltip(): void
    {
        $this->createProduct();
        $this->client->loginUser($this->createUser('product-row-tooltip@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']));
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[title="Open the product detail page"]');
        $this->assertSelectorNotExists('a[title="product.action.show_product_tooltip"]');
    }

    public function testProductListExposesShortcutAndExportTooltipForSuperAdmin(): void
    {
        $this->client->loginUser($this->createUser('product-admin@test.com', ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']));
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[data-lumine-shortcuts-target="trigger"][data-lumine-shortcuts-key="alt+n"]');
        $this->assertSelectorExists('a[title="Download the filtered product list"]');
    }

    /**
     * @param list<string> $roles
     */
    private function createUser(string $email, array $roles = ['ROLE_ADMIN']): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail($email)
            ->setRoles($roles);
        $user->setPassword('$2y$13$fake-bcrypt-hash-for-tests');

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
