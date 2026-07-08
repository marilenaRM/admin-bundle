<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use App\Entity\User;
use App\Weather\WeatherDataProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests for BKL-263 — richer Weather fixtures and data-driven
 * dashboard charts (WeatherTrendChart, WeatherCityTempChart, WeatherConditionChart,
 * WeatherStatsWidget), all resolved as class-string widgets with WeatherDataProvider
 * autowired (BKL-222 service-injection pattern applied to a non-Doctrine provider).
 */
final class WeatherDashboardChartsTest extends WebTestCase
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

    public function testWeatherDashboardRendersOneChartOfEachType(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();

        self::assertGreaterThanOrEqual(
            1,
            $crawler->filter('canvas[data-chart-type-value="line"]')->count(),
            'Expected at least one line chart (WeatherTrendChart) on the Weather dashboard.',
        );
        self::assertGreaterThanOrEqual(
            1,
            $crawler->filter('canvas[data-chart-type-value="bar"]')->count(),
            'Expected at least one bar chart (WeatherCityTempChart) on the Weather dashboard.',
        );
        self::assertGreaterThanOrEqual(
            1,
            $crawler->filter('canvas[data-chart-type-value="pie"]')->count(),
            'Expected at least one pie chart (WeatherConditionChart) on the Weather dashboard.',
        );
    }

    public function testWeatherDashboardChartsHaveNonEmptyData(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();

        foreach (['line', 'bar', 'pie'] as $type) {
            $canvas = $crawler->filter(sprintf('canvas[data-chart-type-value="%s"]', $type));
            self::assertGreaterThanOrEqual(1, $canvas->count(), sprintf('Missing "%s" chart canvas.', $type));

            $labels = (string) $canvas->first()->attr('data-chart-labels-value');
            $values = (string) $canvas->first()->attr('data-chart-data-value');

            self::assertNotSame('[]', $labels, sprintf('"%s" chart labels must not be empty.', $type));
            self::assertNotSame('[]', $values, sprintf('"%s" chart data must not be empty.', $type));

            $decodedLabels = json_decode($labels, true, flags: \JSON_THROW_ON_ERROR);
            $decodedValues = json_decode($values, true, flags: \JSON_THROW_ON_ERROR);
            self::assertNotEmpty($decodedLabels);
            self::assertNotEmpty($decodedValues);
            self::assertCount(\count($decodedLabels), $decodedValues);
        }
    }

    public function testWeatherDashboardRendersAggregateStatsWidget(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        // WeatherStatsWidget's dedicated template (weather_stats.html.twig)
        self::assertStringContainsString('Average temperature', $content);
        self::assertStringContainsString('Wettest city', $content);
        self::assertStringContainsString('Windiest city', $content);
    }

    public function testWeatherDashboardRendersStatsCardsWithComputedValues(): void
    {
        $this->loginAdmin();
        $crawler = $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();

        $statValues = $crawler->filter('[data-lumine-stats-card-value]')
            ->each(static fn ($node) => trim($node->text()));

        // "Cities monitored" and "Forecast days" stats cards both resolve to non-zero
        // numeric values computed from WeatherDataProvider's forecast horizon.
        self::assertContains((string) WeatherDataProvider::FORECAST_HORIZON_DAYS, $statValues);
        self::assertNotContains('0', $statValues);
    }

    public function testWeatherDashboardShowcaseListsDashboardCharts(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/dashboard/weather');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('[data-lumine-showcase]');
        $this->assertSelectorTextContains('[data-lumine-showcase]', 'Dashboard charts');
    }

    public function testWeatherDashboardRequiresAuth(): void
    {
        $this->client->request('GET', '/admin/dashboard/weather');
        $this->assertResponseRedirects();
    }

    // --- Helpers ---

    private function loginAdmin(): void
    {
        $user = (new User())
            ->setName('Admin')
            ->setEmail('admin@weather-charts-test.com')
            ->setRoles(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'])
            ->setPassword('admin');
        $this->em->persist($user);
        $this->em->flush();

        $this->client->loginUser($user);
    }
}
