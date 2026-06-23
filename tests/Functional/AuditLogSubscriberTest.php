<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\AdminAuditLog;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuditLogSubscriberTest extends WebTestCase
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
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_audit_log, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testCreateActionPersistsAuditLogEntry(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'Audit Test Product',
            'form[price]' => '12.99',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();

        $logs = $this->em->getRepository(AdminAuditLog::class)->findAll();
        $this->assertCount(1, $logs);

        $log = $logs[0];
        $this->assertSame('create', $log->getAction());
        $this->assertSame('product', $log->getResource());
        $this->assertSame(Product::class, $log->getEntityClass());
        $this->assertNotEmpty($log->getEntityId());
        $this->assertSame('audit-admin@test.com', $log->getUser());
        $this->assertInstanceOf(\DateTimeImmutable::class, $log->getCreatedAt());
    }

    public function testUpdateActionPersistsAuditLogEntry(): void
    {
        $product = $this->createProduct('To Update');
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/edit");
        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'Updated Product',
            'form[price]' => '15.00',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();

        $logs = $this->em->getRepository(AdminAuditLog::class)->findBy(['action' => 'update']);
        $this->assertCount(1, $logs);
        $this->assertSame('update', $logs[0]->getAction());
        $this->assertSame('product', $logs[0]->getResource());
    }

    public function testDeleteActionPersistsAuditLogEntry(): void
    {
        $product = $this->createProduct('To Delete');
        $id = $product->getId();
        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', "/admin/product/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();

        $logs = $this->em->getRepository(AdminAuditLog::class)->findBy(['action' => 'delete']);
        $this->assertCount(1, $logs);
        $this->assertSame('delete', $logs[0]->getAction());
        $this->assertSame((string) $id, $logs[0]->getEntityId());
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'audit-admin@test.com',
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
