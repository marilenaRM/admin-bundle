<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-243: the /features page is a showcase index that
 * lists demonstrated bundle capabilities grouped by category, each linking to
 * the demo resource that illustrates it and to its documentation.
 */
final class FeaturesIndexTest extends WebTestCase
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
            ->setName('Admin')
            ->setEmail('admin@features-index-test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function testFeaturesIndexIsSuccessfulForAdmin(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/features');

        $this->assertResponseIsSuccessful();

        // At least three category sections are rendered.
        self::assertGreaterThanOrEqual(3, $crawler->filter('section[aria-labelledby^="feature-category-"]')->count());
    }

    public function testFeaturesIndexLinksToAtLeastThreeDemoResources(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/features');

        $this->assertResponseIsSuccessful();

        $resourceLinks = [];
        foreach ($crawler->filter('a[href^="/admin/"]') as $anchor) {
            $href = (string) $anchor->getAttribute('href');
            // Resource list URLs look like /admin/<slug>; skip nested and page URLs.
            if (1 === preg_match('#^/admin/[a-z0-9-]+$#', $href) && '/admin/features' !== $href) {
                $resourceLinks[$href] = true;
            }
        }

        self::assertGreaterThanOrEqual(
            3,
            \count($resourceLinks),
            'The features index should link to at least three demo resources.',
        );
    }

    public function testFeaturesIndexLinksToDocumentation(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', '/admin/features');

        $this->assertResponseIsSuccessful();
        self::assertGreaterThan(0, $crawler->filter('a[href*="/blob/main/docs/"][target="_blank"]')->count());
    }

    public function testFeaturesIndexDeniesAnonymousAccess(): void
    {
        $this->client->request('GET', '/admin/features');

        self::assertResponseStatusCodeSame(302);
    }
}
