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
 * Verifies that SettingsResource renders the intl fields (BKL-253):
 * CountryField, CurrencyField, LanguageField, LocaleField and TimezoneField,
 * on both the show (infolist) and edit (form) pages, including the
 * fallback rendering for null values.
 */
final class SettingsIntlFieldsTest extends WebTestCase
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
            ->setEmail('admin@settings-intl-fields-test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createSetting(): Setting
    {
        $setting = (new Setting())
            ->setCountry('FR')
            ->setCurrency('EUR')
            ->setLanguage('fr')
            ->setLocale('fr_FR')
            ->setTimezone('Europe/Paris');
        $this->em->persist($setting);
        $this->em->flush();

        return $setting;
    }

    private function createSettingWithNullIntlFields(): Setting
    {
        $setting = (new Setting())
            ->setCountry(null)
            ->setCurrency(null)
            ->setLanguage(null)
            ->setLocale(null)
            ->setTimezone(null);
        $this->em->persist($setting);
        $this->em->flush();

        return $setting;
    }

    public function testShowRendersIntlFieldRawValues(): void
    {
        $setting = $this->createSetting();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/setting/{$setting->getId()}");

        $this->assertResponseIsSuccessful();

        // configureInfolist() uses plain TextEntry for these properties (no
        // formatStateUsing() callback), so the infolist shows the raw stored
        // codes, not the localized names — localization happens on the form
        // (ChoiceType/TimezoneType option labels), asserted separately below.
        $this->assertSelectorTextContains('body', 'FR');
        $this->assertSelectorTextContains('body', 'EUR');
        $this->assertSelectorTextContains('body', 'fr_FR');
        $this->assertSelectorTextContains('body', 'Europe/Paris');
    }

    public function testEditFormContainsIntlFieldSelectsWithLocalizedOptionLabels(): void
    {
        $setting = $this->createSetting();

        $this->client->loginUser($this->createAdminUser());
        $crawler = $this->client->request('GET', "/admin/setting/{$setting->getId()}/edit");

        $this->assertResponseIsSuccessful();

        $this->assertSelectorExists('select[name="form[country]"]');
        $this->assertSelectorExists('select[name="form[currency]"]');
        $this->assertSelectorExists('select[name="form[language]"]');
        $this->assertSelectorExists('select[name="form[locale]"]');
        $this->assertSelectorExists('select[name="form[timezone]"]');

        // CountryField stores the ISO alpha-2 code as the selected option value...
        $selectedCountry = $crawler->filter('select[name="form[country]"] option[selected]')->attr('value');
        $this->assertSame('FR', $selectedCountry);

        // ...while the option label is the localized country name (fr is the
        // app default locale), proving CountryField's Countries-backed choices
        // are wired into the form, not just raw codes.
        $countryLabel = $crawler->filter('select[name="form[country]"] option[selected]')->text();
        $this->assertStringContainsString('France', $countryLabel);
    }

    public function testShowFallsBackToDashForNullIntlFields(): void
    {
        $setting = $this->createSettingWithNullIntlFields();

        $this->client->loginUser($this->createAdminUser());
        $this->client->request('GET', "/admin/setting/{$setting->getId()}");

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '—');
    }
}
