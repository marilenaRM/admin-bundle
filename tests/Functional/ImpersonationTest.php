<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests the impersonation (switch_user) UI in the admin sidebar.
 * Uses environment "test_impersonation" (packages/test_impersonation/lumine_admin.yaml → impersonation.enabled: true).
 */
final class ImpersonationTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        static::bootKernel(['environment' => 'test_impersonation']);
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
        $this->client = static::createClient(['environment' => 'test_impersonation']);
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testSwitchUserFormIsVisibleForAllowedRole(): void
    {
        $superAdmin = $this->createUser('Super Admin', 'super-impersonate@test.com', ['ROLE_ADMIN', 'ROLE_ALLOWED_TO_SWITCH']);

        $this->client->loginUser($superAdmin);
        $crawler = $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="_switch_user"]');
        $this->assertSelectorExists('form[method="get"] input[name="_switch_user"]');
    }

    public function testSwitchUserFormIsHiddenWithoutAllowedRole(): void
    {
        $admin = $this->createUser('Admin', 'admin-no-switch@test.com', ['ROLE_ADMIN']);

        $this->client->loginUser($admin);
        $crawler = $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('input[name="_switch_user"]');
    }

    public function testExitImpersonationLinkIsShownWhenImpersonating(): void
    {
        // Create the impersonator and the target user
        $superAdmin = $this->createUser('Super Admin', 'super-exit@test.com', ['ROLE_ADMIN', 'ROLE_ALLOWED_TO_SWITCH']);
        $target = $this->createUser('Target User', 'target-exit@test.com', ['ROLE_ADMIN']);

        $this->client->loginUser($superAdmin);

        // Switch to target user
        $this->client->request('GET', '/admin?_switch_user=' . $target->getEmail());
        $this->assertResponseRedirects();
        $this->client->followRedirect();

        $this->assertSelectorExists('a[href*="_switch_user=_exit"]');
        $this->assertSelectorTextContains('a[href*="_switch_user=_exit"]', 'Exit impersonation');
    }

    public function testSwitchUserFormIsHiddenWhenImpersonationDisabled(): void
    {
        // Use default "test" environment (impersonation.enabled defaults to false)
        $client = static::createClient();
        $superAdmin = $this->createUser('Super Admin2', 'super-disabled@test.com', ['ROLE_ADMIN', 'ROLE_ALLOWED_TO_SWITCH']);

        $client->loginUser($superAdmin);
        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $client->getResponse(); // ensure response is available
        $content = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('_switch_user', $content);
    }

    private function createUser(string $name, string $email, array $roles): User
    {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('password');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
