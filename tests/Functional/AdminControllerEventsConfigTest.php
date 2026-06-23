<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests that the lumine_admin.events configuration correctly enables/disables event dispatching.
 * Uses environment "test_no_events" (packages/test_no_events/lumine_admin.yaml → events.enabled: false).
 */
final class AdminControllerEventsConfigTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        static::bootKernel(['environment' => 'test_no_events']);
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
        $this->client = static::createClient(['environment' => 'test_no_events']);
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testEventsParameterIsCorrectlyDisabled(): void
    {
        $config = static::getContainer()->getParameter('lumine_admin.events');

        $this->assertFalse($config['enabled']);
        $this->assertTrue($config['create']);
        $this->assertTrue($config['update']);
        $this->assertTrue($config['delete']);
    }

    public function testCreateEventNotDispatchedWhenEventsDisabled(): void
    {
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'No-Event Product',
            'form[price]' => '9.99',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');
        $this->assertFalse($listener->called, 'Create events must not fire when events.enabled is false.');
    }

    public function testUpdateEventNotDispatchedWhenEventsDisabled(): void
    {
        $product = $this->createProduct('Original');
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/edit");

        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'Updated',
            'form[price]' => '19.99',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');
        $this->assertFalse($listener->called, 'Update events must not fire when events.enabled is false.');
    }

    public function testDeleteEventNotDispatchedWhenEventsDisabled(): void
    {
        $product = $this->createProduct('To Delete');
        $id = $product->getId();
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');
        $this->assertFalse($listener->called, 'Delete events must not fire when events.enabled is false.');
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin-config@test.com',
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

    private function createProduct(string $name = 'Test Product', string $price = '9.99', bool $inStock = true): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock($inStock);
        $this->em->persist($product);
        $this->em->flush();
        return $product;
    }
}
