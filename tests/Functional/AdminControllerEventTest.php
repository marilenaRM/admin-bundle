<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminControllerEventTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testBeforeCreateStopPropagationPreventsInsert(): void
    {
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();
        $listener->shouldStop = true;

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'Stopped Product',
            'form[price]' => '9.99',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(200);

        $this->em->clear();
        $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Stopped Product']);
        $this->assertNull($product);
        $this->assertTrue($listener->called);
    }

    public function testAfterCreateFiresAfterSuccessfulCreate(): void
    {
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/product/new');

        $form = $crawler->selectButton('Create')->form([
            'form[name]' => 'AfterCreate Product',
            'form[price]' => '19.99',
            'form[inStock]' => '1',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'AfterCreate Product']);
        $this->assertNotNull($product);
        $this->assertTrue($listener->called);
    }

    public function testBeforeUpdateStopPropagationPreventsFlush(): void
    {
        $product = $this->createProduct('Original Name');
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();
        $listener->shouldStop = true;

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/edit");

        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'Updated Name',
            'form[price]' => '49.99',
        ]);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(200);

        $this->em->clear();
        $unchanged = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('Original Name', $unchanged->getName());
        $this->assertTrue($listener->called);
    }

    public function testAfterUpdateFiresAfterSuccessfulEdit(): void
    {
        $product = $this->createProduct('Before Update');
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$product->getId()}/edit");

        $form = $crawler->selectButton('Save')->form([
            'form[name]' => 'After Update',
            'form[price]' => '29.99',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertSame('After Update', $updated->getName());
        $this->assertTrue($listener->called);
    }

    public function testBeforeDeleteStopPropagationPreventsRemoval(): void
    {
        $product = $this->createProduct('Do Not Delete');
        $id = $product->getId();
        $listener = static::getContainer()->get(TestCrudEventListener::class);
        $listener->reset();
        $listener->shouldStop = true;

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/product/{$id}/edit");
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/product');

        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(Product::class)->find($id));
        $this->assertTrue($listener->called);
    }

    public function testAfterDeleteFiresAfterSuccessfulDelete(): void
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

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Product::class)->find($id));
        $this->assertTrue($listener->called);
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin-event@test.com',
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
