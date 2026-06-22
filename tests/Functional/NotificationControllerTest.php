<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NotificationControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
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
        $this->client->loginUser($this->createAdminUser());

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
        $this->client->loginUser($this->createAdminUser());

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
        return (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('admin');
    }
}
