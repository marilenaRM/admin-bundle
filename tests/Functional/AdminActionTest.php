<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for #[AdminAction] — controller methods exposed in the admin layout.
 */
final class AdminActionTest extends WebTestCase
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

    // --- Route generation ---

    public function testAdminActionRouteIsGenerated(): void
    {
        static::bootKernel();
        $router = static::getContainer()->get('router');

        $url = $router->generate('app_admin_sales_report');

        self::assertSame('/admin/sales-report', $url);
    }

    // --- Security ---

    public function testAdminActionRedirectsWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/admin/sales-report');

        $this->assertResponseRedirects();
    }

    public function testAdminActionDeniedForUnprivilegedUser(): void
    {
        $user = $this->createUser(['ROLE_USER']);
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/sales-report');

        $this->assertResponseStatusCodeSame(403);
    }

    // --- Layout integration ---

    public function testAdminActionRendersAdminLayout(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/sales-report');

        $this->assertResponseIsSuccessful();
        // Sidebar is present (admin layout rendered)
        $this->assertSelectorExists('#lumine-sidebar');
        // Page content is rendered
        $this->assertSelectorTextContains('h1', 'Sales Report');
    }

    public function testAdminActionSidebarContainsNavigation(): void
    {
        $this->client->loginUser($this->createAdminUser());

        $this->client->request('GET', '/admin/sales-report');

        $this->assertResponseIsSuccessful();
        // Navigation link to dashboard must appear in the sidebar
        $this->assertSelectorExists('nav a[href="/admin"]');
    }

    // --- Helpers ---

    private function createAdminUser(): User
    {
        return $this->createUser(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
    }

    private function createUser(array $roles): User
    {
        $user = (new User())
            ->setName('Test User')
            ->setEmail('user-' . uniqid() . '@test.com')
            ->setRoles($roles)
            ->setPassword('password');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
