<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for the NavigationGroup collapsible feature (BKL-227).
 */
final class SidebarCollapsibleTest extends WebTestCase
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

    public function testCollapsibleGroupRendersButtonWithController(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        // Collapsible groups in AppDashboard must render a Stimulus controller
        self::assertStringContainsString('data-controller="lumine-nav-group"', $content);
    }

    public function testCollapsibleGroupRendersStorageKeyAttribute(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        // Storage key must include the dashboard slug and group label
        self::assertStringContainsString('data-lumine-nav-group-storage-key-value="lumine_nav_ecommerce_', $content);
    }

    public function testCollapsibleGroupRendersOpenValueAttribute(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        // Open-by-default groups must have open-value="true"
        self::assertStringContainsString('data-lumine-nav-group-open-value="true"', $content);
    }

    public function testCollapsibleGroupRendersToggleButton(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        // Button with toggle action must exist
        $this->assertSelectorExists('[data-action="click->lumine-nav-group#toggle"]');
    }

    public function testCollapsibleGroupRendersContentTarget(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-nav-group-target="content"]');
    }

    public function testCollapsibleGroupRendersChevronTarget(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-nav-group-target="chevron"]');
    }

    public function testHrDashboardCollapsibleGroupHasController(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('data-controller="lumine-nav-group"', $content);
        self::assertStringContainsString('data-lumine-nav-group-storage-key-value="lumine_nav_hr_', $content);
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@sidebar-collapsible-test.com',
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
