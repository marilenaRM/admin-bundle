<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-276 — dashboard title/subtitle translation via the
 * app's `messages` domain, alongside the bundle-domain `nav.`/`dashboard.` keys.
 */
final class DashboardTitleI18nTest extends WebTestCase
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

    public function testHrDashboardRendersEnglishTranslations(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin1', 'admin1@dashboard-i18n-test.com'));
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Human Resources');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Employees, contracts and leave management', $content);
    }

    public function testHrDashboardRendersFrenchTranslations(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin2', 'admin2@dashboard-i18n-test.com'));
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->request('GET', '/admin/dashboard/hr');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Ressources Humaines');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Gestion des collaborateurs, contrats et congés', $content);
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    public function testEcommerceDashboardRendersEnglishTranslations(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin3', 'admin3@dashboard-i18n-test.com'));
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Sales, orders and product catalog tracking', $content);
    }

    public function testEcommerceDashboardRendersFrenchTranslations(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin4', 'admin4@dashboard-i18n-test.com'));
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->request('GET', '/admin/dashboard/ecommerce');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Suivi des ventes, commandes et catalogue produit', $content);
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    public function testWeatherDashboardRendersEnglishTranslations(): void
    {
        $this->client->loginUser($this->createWeatherAdminUser('admin5@dashboard-i18n-test.com'));
        $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('7-day forecast', $content);
        self::assertStringContainsString('Powered by Open-Meteo (CC BY 4.0)', $content);
    }

    public function testWeatherDashboardRendersFrenchTranslations(): void
    {
        $this->client->loginUser($this->createWeatherAdminUser('admin6@dashboard-i18n-test.com'));
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Prévisions sur 7 jours', $content);
        self::assertStringContainsString('Powered by Open-Meteo (CC BY 4.0)', $content);
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    public function testLiteralTitleDashboardRendersVerbatimInEnglish(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin7', 'admin7@dashboard-i18n-test.com'));
        $this->client->request('GET', '/admin/dashboard/literal-title');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Untranslated Fixture Title');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Untranslated fixture subtitle', $content);
    }

    public function testLiteralTitleDashboardRendersVerbatimInFrench(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin8', 'admin8@dashboard-i18n-test.com'));
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->request('GET', '/admin/dashboard/literal-title');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Untranslated Fixture Title');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Untranslated fixture subtitle', $content);
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    public function testDefaultKeysDashboardResolvesBundleDomainInEnglish(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin9', 'admin9@dashboard-i18n-test.com'));
        $this->client->request('GET', '/admin/dashboard/default-keys');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Dashboard');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Overview of your resources', $content);
    }

    public function testDefaultKeysDashboardResolvesBundleDomainInFrench(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin10', 'admin10@dashboard-i18n-test.com'));
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', 'fr');
        $this->client->request('GET', '/admin/dashboard/default-keys');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Tableau de bord');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Vue d&#039;ensemble de vos ressources', $content);
        $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', '');
    }

    private function createAdminUser(
        string $name = 'Admin',
        string $email = 'admin@dashboard-i18n-test.com',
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

    private function createWeatherAdminUser(string $email): User
    {
        return $this->createAdminUser('WeatherAdmin', $email, ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN']);
    }
}
