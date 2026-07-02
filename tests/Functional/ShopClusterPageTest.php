<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Category;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ShopClusterPageTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE category, tag, "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testShopClusterLandingListsDomainResourcesWithCounts(): void
    {
        $this->createCategory('Books');
        $this->createCategory('Games');
        $this->createTag('Featured');

        $this->client->loginUser($this->createAdminUser());

        $crawler = $this->client->request('GET', '/admin/shop');

        $this->assertResponseIsSuccessful();

        // Each Shop-domain resource is listed on the cluster landing with a
        // shortcut to its list route.
        $this->assertSelectorExists('a[data-cluster-resource="product"][href="/admin/product"]');
        $this->assertSelectorExists('a[data-cluster-resource="order"][href="/admin/order"]');
        $this->assertSelectorExists('a[data-cluster-resource="category"][href="/admin/category"]');
        $this->assertSelectorExists('a[data-cluster-resource="tag"][href="/admin/tag"]');

        // Counts are computed via the EntityManager.
        $categoryCount = $crawler->filter('a[data-cluster-resource="category"] [data-cluster-count]')->text();
        self::assertSame('2', trim($categoryCount));

        $tagCount = $crawler->filter('a[data-cluster-resource="tag"] [data-cluster-count]')->text();
        self::assertSame('1', trim($tagCount));
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('Shop Admin')
            ->setEmail('shop-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createCategory(string $name): void
    {
        $this->em->persist((new Category())->setName($name));
        $this->em->flush();
    }

    private function createTag(string $name): void
    {
        $this->em->persist((new Tag())->setName($name));
        $this->em->flush();
    }
}
