<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-222: class-string widgets resolved from the DI container in configureWidgets().
 */
final class DashboardWidgetServiceTest extends WebTestCase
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

    public function testDashboardRendersClassStringWidget(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        // The ServiceAwareWidget (registered as class-string) sets data-widget-status="service-injected"
        // proving it was resolved from the container with its LoggerInterface dependency autowired.
        $this->assertSelectorExists('[data-widget-status="service-injected"]');
    }

    public function testDashboardRendersInstanceWidgetAndClassStringWidgetTogether(): void
    {
        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        // Service-aware widget (class-string) is present
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('service-injected', $content);
        // Plain instance widget (StatsCard) is also present
        $this->assertSelectorExists('[data-lumine-stats-card-value]');
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@widget-service-test.com',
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
