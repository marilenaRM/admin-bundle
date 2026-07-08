<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Sensiolabs\LumineAdminBundle\Controller\LocaleController;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Guards the `dir` attribute on `<html>`: it must switch to "rtl" for a
 * locale configured in `lumine_admin.rtl_locales` (the demo app enables
 * "ar" for tests) and stay "ltr" for every other locale, including the
 * default one nothing has switched yet.
 */
final class RtlDirectionTest extends WebTestCase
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
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $conn = $this->em->getConnection();
        $conn->executeStatement('TRUNCATE TABLE "user" RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    public function testDefaultLocaleRendersLtr(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin LTR', 'rtl-default@test.com'));

        $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertMatchesRegularExpression('/<html[^>]*\bdir="ltr"/', $html);
        self::assertDoesNotMatchRegularExpression('/<html[^>]*\bdir="rtl"/', $html);
    }

    public function testRtlLocaleRendersRtl(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin RTL', 'rtl-arabic@test.com'));
        $this->switchSessionLocale('ar');

        $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertMatchesRegularExpression('/<html[^>]*\bdir="rtl"/', $html);
        self::assertMatchesRegularExpression('/<html[^>]*\blang="ar"/', $html);
    }

    public function testNonRtlLocaleSwitchStillRendersLtr(): void
    {
        $this->client->loginUser($this->createAdminUser('Admin FR', 'rtl-french@test.com'));
        $this->switchSessionLocale('fr');

        $this->client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertMatchesRegularExpression('/<html[^>]*\bdir="ltr"/', $html);
    }

    private function createAdminUser(string $name, string $email): User
    {
        $user = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /**
     * Mirrors what LocaleController stores after a successful `/admin/_locale`
     * switch: AdminLocaleListener reads this session key on the next request
     * and applies the locale. Writing it directly avoids depending on the
     * locale also being listed in lumine_admin.locales (rtl_locales is
     * intentionally independent from the language-switcher list).
     */
    private function switchSessionLocale(string $locale): void
    {
        $this->client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();

        $session = $this->client->getRequest()->getSession();
        $session->set(LocaleController::SESSION_KEY, $locale);
        $session->save();
    }
}
