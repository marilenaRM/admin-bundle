<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\Setting;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Verifies that SettingsResource show page renders the branding infolist,
 * including the ColorPalette-derived brand swatch.
 */
final class SettingsInfolistTest extends WebTestCase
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
        $conn->executeStatement('TRUNCATE TABLE "user", product, category, tag, article, media, setting, "order", order_item, note, admin_test_code_named_record RESTART IDENTITY CASCADE');
        $this->em->clear();
    }

    private function createAdminUser(): User
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail('admin@settings-infolist-test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createSetting(string $brandColor): Setting
    {
        $setting = (new Setting())
            ->setBrandColor($brandColor)
            ->setItemsPerPage(25)
            ->setMetadata(['tier' => 'premium']);
        $this->em->persist($setting);
        $this->em->flush();

        return $setting;
    }

    public function testShowRendersBrandingInfolistWithDerivedSwatch(): void
    {
        $setting = $this->createSetting('#3b82f6');

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/setting/{$setting->getId()}");

        $this->assertResponseIsSuccessful();

        // Section header
        $this->assertSelectorTextContains('body', 'Branding');

        // TextEntry — raw brand color value
        $this->assertSelectorTextContains('body', '#3b82f6');

        // BadgeEntry — swatch derived from brand color (#3b82f6 -> blue palette).
        // Scope the assertion to the infolist badge itself; page chrome such as
        // the showcase banner and sidebar also carries blue utility classes.
        $swatchClass = $crawler->filter('dd span.rounded-full')->attr('class');
        $this->assertStringContainsString('bg-blue-100', $swatchClass);
        $this->assertStringContainsString('text-blue-800', $swatchClass);

        // TextEntry — items per page
        $this->assertSelectorTextContains('body', '25');

        // KeyValueEntry — metadata
        $this->assertSelectorTextContains('body', 'tier');
    }

    public function testShowFallsBackToGraySwatchForUnknownBrandColor(): void
    {
        $setting = $this->createSetting('#123456');

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/setting/{$setting->getId()}");

        $this->assertResponseIsSuccessful();

        // Scope to the infolist badge: an unknown hex must fall back to the gray
        // palette. Asserting on the whole page would match unrelated blue chrome
        // (showcase banner, sidebar) and give a false negative.
        $swatchClass = $crawler->filter('dd span.rounded-full')->attr('class');
        $this->assertStringContainsString('bg-gray-100', $swatchClass);
        $this->assertStringNotContainsString('bg-blue-100', $swatchClass);
    }
}
