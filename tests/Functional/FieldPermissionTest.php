<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\Product;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for field-level permissions (BKL-223).
 *
 * SecuredFieldProductResource exposes:
 *  - "name"  — no permission restriction
 *  - "price" — requires ROLE_SUPERADMIN (via setPermission())
 *
 * Expectations:
 *  - A user with ROLE_ADMIN only must NOT see the "price" field in list or form.
 *  - A user with ROLE_SUPERADMIN must see the "price" field in list and form.
 */
final class FieldPermissionTest extends WebTestCase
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

    // --- List view ---

    public function testListHidesSecuredFieldForUnprivilegedUser(): void
    {
        $this->createProduct('Widget', '19.99');
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/secured-field-product');

        $this->assertResponseIsSuccessful();
        // The "Name" column must always be visible
        $this->assertSelectorTextContains('table thead', 'Name');
        // The "Price" column must not appear for ROLE_ADMIN (lacks ROLE_SUPERADMIN)
        $this->assertSelectorTextNotContains('table thead', 'Price');
    }

    public function testListShowsSecuredFieldForPrivilegedUser(): void
    {
        $this->createProduct('Widget', '19.99');
        $this->client->loginUser($this->createSuperAdminUser());
        $this->client->request('GET', '/admin/secured-field-product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('table thead', 'Name');
        $this->assertSelectorTextContains('table thead', 'Price');
    }

    // --- Form view (create) ---

    public function testFormHidesSecuredFieldForUnprivilegedUser(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/secured-field-product/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[name="form[name]"]');
        $this->assertSelectorNotExists('[name="form[price]"]');
    }

    public function testFormShowsSecuredFieldForPrivilegedUser(): void
    {
        $this->client->loginUser($this->createSuperAdminUser());
        $this->client->request('GET', '/admin/secured-field-product/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[name="form[name]"]');
        $this->assertSelectorExists('[name="form[price]"]');
    }

    // --- Helpers ---

    private function createAdminUser(string $email = 'admin@field-permission-test.com'): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createSuperAdminUser(string $email = 'superadmin@field-permission-test.com'): User
    {
        $user = (new User())
            ->setName('Super Admin')
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPERADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createProduct(string $name = 'Test Product', string $price = '9.99'): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price);
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }
}
