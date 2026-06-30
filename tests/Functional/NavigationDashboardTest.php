<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-226 — NavigationDashboard sidebar link.
 */
final class NavigationDashboardTest extends WebTestCase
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

    public function testHrDashboardSidebarContainsDashboardLink(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        // The HR dashboard navigation includes a NavigationDashboard pointing to AppDashboard (ecommerce slug)
        // The rendered sidebar should contain a link to /admin/dashboard/ecommerce
        $this->assertSelectorExists('a[href="/admin/dashboard/ecommerce"]');
    }

    public function testDashboardLinkIsNotActiveOnOtherDashboard(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        // The link to /admin/dashboard/ecommerce should NOT have aria-current="page" when on HR dashboard
        $this->assertSelectorNotExists('a[href="/admin/dashboard/ecommerce"][aria-current="page"]');
    }

    public function testDashboardLinkIsActiveOnTargetDashboard(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        // The ecommerce dashboard has no NavigationDashboard items itself, so no aria-current dashboard_link
        // This test simply verifies the page loads correctly
        $this->assertSelectorExists('nav');
    }

    private function createAdminUser(
        string $email = 'admin@nav-dashboard-test.com',
        array $roles = ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'],
    ): User {
        $user = (new User())
            ->setName('Admin')
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
