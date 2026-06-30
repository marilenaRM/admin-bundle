<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Functional tests for BKL-232 — applyDiscount() called on Webcam HD 1080p and Casque audio fixtures.
 */
final class ProductDiscountFixtureTest extends WebTestCase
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
        $this->em->getConnection()->executeStatement(
            'TRUNCATE TABLE "user", product, category, tag, article, comment, note, media, setting, "order", order_item, department, employee, leave_request, quote RESTART IDENTITY CASCADE'
        );
        $this->em->clear();

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $fixtures = new AppFixtures($hasher);
        $fixtures->load($this->em);
        $this->em->clear();
    }

    public function testWebcamHasDiscountPercent(): void
    {
        $webcam = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Webcam HD 1080p']);

        $this->assertNotNull($webcam, 'Product "Webcam HD 1080p" must exist in fixtures.');
        $this->assertSame(20, $webcam->getDiscountPercent(), '"Webcam HD 1080p" must have a 20% discount.');
        $this->assertNotNull($webcam->getOriginalPrice(), '"Webcam HD 1080p" must have an original price set.');
    }

    public function testCasqueAudioHasDiscountPercent(): void
    {
        $casque = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Casque audio']);

        $this->assertNotNull($casque, 'Product "Casque audio" must exist in fixtures.');
        $this->assertSame(15, $casque->getDiscountPercent(), '"Casque audio" must have a 15% discount.');
        $this->assertNotNull($casque->getOriginalPrice(), '"Casque audio" must have an original price set.');
    }

    public function testAtLeastTwoDiscountedProductsExist(): void
    {
        $discounted = $this->em->getRepository(Product::class)
            ->createQueryBuilder('p')
            ->where('p.discountPercent IS NOT NULL')
            ->getQuery()
            ->getResult();

        $this->assertGreaterThanOrEqual(2, count($discounted), 'At least two products must have a discount.');
    }

    public function testProductListPageShowsDiscountedProducts(): void
    {
        $admin = new User();
        $admin->setName('Admin')->setEmail('admin-discount-test@example.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])->setPassword('admin');
        $this->em->persist($admin);
        $this->em->flush();

        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('table');
    }
}
