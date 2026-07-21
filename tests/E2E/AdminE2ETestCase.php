<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

use App\Entity\Category;
use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\Product;
use App\Entity\User;
use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class AdminE2ETestCase extends PlaywrightTestCase
{
    protected EntityManagerInterface $em;

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel('test', false);
    }

    public static function setUpBeforeClass(): void
    {
        if (!self::e2eEnabled()) {
            return;
        }

        static::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $connection = $em->getConnection();
        $connection->executeStatement('DROP SCHEMA IF EXISTS public CASCADE');
        $connection->executeStatement('CREATE SCHEMA public');
        $connection->executeStatement('GRANT ALL ON SCHEMA public TO PUBLIC');
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->executeStatement(
            'TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note RESTART IDENTITY CASCADE'
        );
        $this->em->clear();
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(string $email, array $roles = ['ROLE_ADMIN'], string $password = 'password'): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword($password);

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /**
     * @param list<string> $roles
     */
    protected function loginAs(string $email = 'admin@test.com', array $roles = ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']): User
    {
        $user = $this->createUser($email, $roles);
        $this->authenticate($email);

        return $user;
    }

    protected function createCategory(string $name = 'Electronics'): Category
    {
        $category = (new Category())->setName($name);
        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    protected function createProduct(string $name = 'Widget', string $price = '19.99', bool $inStock = true, ?Category $category = null): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setPrice($price)
            ->setInStock($inStock);

        if (null !== $category) {
            $product->setCategory($category);
        }

        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    protected function createOrder(User $customer, OrderStatus $status = OrderStatus::Pending): Order
    {
        $order = (new Order())
            ->setCustomer($customer)
            ->setStatus($status);

        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }

    private static function e2eEnabled(): bool
    {
        return '1' === ($_ENV['PLAYWRIGHT_E2E'] ?? $_SERVER['PLAYWRIGHT_E2E'] ?? getenv('PLAYWRIGHT_E2E'));
    }
}
