<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NotificationControllerTest extends WebTestCase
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

    public function testMarkReadRequiresAuthentication(): void
    {
        $this->client->request('POST', '/admin/_notifications/mark-read', [
            '_token' => 'any',
        ]);

        $this->assertResponseRedirects();
    }

    public function testMarkAllRead(): void
    {
        $this->client->loginUser($this->createAdminUser());

        // Establish a session with a GET request to get a valid session
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();

        // Inject a valid CSRF token into the session
        $session = $this->client->getRequest()->getSession();
        $token = 'test_notifications_csrf_token';
        $session->set('_csrf/lumine_admin_notifications', $token);
        $session->save();

        $this->client->request('POST', '/admin/_notifications/mark-read', [
            '_token' => $token,
            // No 'id' param → markAllAsRead()
        ]);

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        self::assertArrayHasKey('unread', $data);
        self::assertSame(0, $data['unread']);
    }

    public function testClear(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin Clear', 'admin-notif-clear@test.com'));

        // Establish a session
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();

        // Inject a valid CSRF token into the session
        $session = $this->client->getRequest()->getSession();
        $token = 'test_notifications_clear_token';
        $session->set('_csrf/lumine_admin_notifications', $token);
        $session->save();

        $this->client->request('POST', '/admin/_notifications/clear', [
            '_token' => $token,
        ]);

        $this->assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        self::assertSame(0, $data['unread']);
    }

    public function testInvalidCsrfReturns403(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin CSRF', 'admin-notif-csrf@test.com'));

        // Establish a session
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();

        $this->client->request('POST', '/admin/_notifications/mark-read', [
            '_token' => 'bad-token',
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin-notif@test.com',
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
