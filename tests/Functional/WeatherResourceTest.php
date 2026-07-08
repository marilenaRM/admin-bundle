<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-229 — WeatherForecast DTO resource with custom DataProvider.
 */
final class WeatherResourceTest extends WebTestCase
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

    public function testWeatherDashboardIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/dashboard/weather');
        $this->assertResponseIsSuccessful();
    }

    public function testWeatherDashboardRequiresAuth(): void
    {
        $this->client->request('GET', '/admin/dashboard/weather');
        $this->assertResponseRedirects();
    }

    public function testWeatherForecastListIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/weatherforecast');
        $this->assertResponseIsSuccessful();
        // The enriched fixtures (BKL-263) include cities from multiple countries;
        // assert two that appear on the first list page (default id DESC order).
        $this->assertSelectorTextContains('body', 'Athens');
        $this->assertSelectorTextContains('body', 'Lisbon');
    }

    public function testWeatherForecastShowIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/weatherforecast/1');
        $this->assertResponseIsSuccessful();
    }

    public function testWeatherForecastCreateIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/weatherforecast/new');
        $this->assertResponseIsSuccessful();
    }

    public function testWeatherForecastEditIsAccessible(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/weatherforecast/2/edit');
        $this->assertResponseIsSuccessful();
    }

    public function testWeatherForecastDeleteIsAccessible(): void
    {
        $this->loginAdmin();

        // Get the edit page for forecast id=20 to retrieve the CSRF token
        $crawler = $this->client->request('GET', '/admin/weatherforecast/20/edit');
        $this->assertResponseIsSuccessful();

        // Submit the delete form
        $form = $crawler->selectButton('Delete')->form();
        $this->client->submit($form);

        $this->assertResponseRedirects('/admin/weatherforecast');
    }

    public function testWeatherForecastSelectFilterByCondition(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/weatherforecast', ['filters' => ['condition' => 'Sunny']]);
        $this->assertResponseIsSuccessful();
    }

    // --- Helpers ---

    private function loginAdmin(): void
    {
        $this->client->loginUser($this->createAdminUser());
    }

    private function createAdminUser(
        string $email = 'admin@weather-test.com',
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
