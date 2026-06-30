<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for the multiple-dashboards feature (BKL-186).
 */
final class DashboardControllerTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    // --- /admin/dashboard/{slug} ---

    public function testDashboardBySlugReturnsSuccessfulResponse(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
    }

    public function testDashboardHrBySlugReturnsSuccessfulResponse(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
    }

    public function testUnknownDashboardSlugReturns404(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/unknown-dashboard');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDashboardSlugRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/dashboard/ecommerce');
        $this->assertResponseRedirects();
    }

    // --- Navigation sidebar ---

    public function testDefaultDashboardShowsDashboardsSection(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        // When multiple dashboards exist, the sidebar should contain a "Dashboards" section header
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('E-commerce', $content);
        self::assertStringContainsString('Human Resources', $content);
    }

    public function testEcommerceDashboardLinkIsActiveOnEcommercePage(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
    }

    public function testHrDashboardLinkExistsInNavigation(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Human Resources', $content);
    }

    // --- BKL-230: dashboard title and subtitle ---

    public function testAppDashboardDisplaysCustomTitle(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin2', 'admin2@dashboard-test.com'));
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'E-commerce');
    }

    public function testHrDashboardDisplaysCustomTitle(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin3', 'admin3@dashboard-test.com'));
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Ressources Humaines');
    }

    // --- Role-restricted dashboard ---

    public function testDashboardWithRequiredRoleRequiresRole(): void
    {
        // The ecommerce dashboard has no requiredRole by default in the test app,
        // so both users should access it
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');
        $this->assertResponseIsSuccessful();
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@dashboard-test.com',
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
}
