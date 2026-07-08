<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-251: the /comparison page presents an honest,
 * factual comparison of LumineAdminBundle against EasyAdminBundle 5.1.
 */
final class ComparisonPageTest extends WebTestCase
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
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('Comparison Admin')
            ->setEmail('comparison-admin@test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function testComparisonPageIsSuccessfulForAdmin(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/comparison');

        $this->assertResponseIsSuccessful();
    }

    public function testComparisonPageDeniesAnonymousAccess(): void
    {
        $this->client->request('GET', '/admin/comparison');

        self::assertResponseStatusCodeSame(302);
    }

    public function testComparisonPageDisplaysExpectedContent(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/comparison');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('main h1', 'LumineAdminBundle vs EasyAdminBundle 5.1');

        self::assertGreaterThanOrEqual(3, $crawler->filter('section[aria-labelledby^="comparison-category-"]')->count());

        self::assertGreaterThan(0, $crawler->filter('tr[data-advantage="lumine"]')->count());
        self::assertGreaterThan(0, $crawler->filter('tr[data-advantage="easyadmin"]')->count());
        self::assertGreaterThan(0, $crawler->filter('tr[data-advantage="tie"]')->count());

        $this->assertSelectorExists('a[href="https://github.com/EasyCorp/EasyAdminBundle"]');
    }
}
