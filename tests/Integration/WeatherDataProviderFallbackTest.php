<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use App\Weather\OpenMeteoForecastSource;
use App\Weather\WeatherCondition;
use App\Weather\WeatherDataProvider;
use App\Weather\WeatherForecast;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BKL-274 perimeter C — network-free proof that WeatherDataProvider falls
 * back to the deterministic generator when the live Open-Meteo source fails,
 * logging exactly one warning, and that persist()/remove() correctly overlay
 * on top of an already-loaded live dataset.
 */
final class WeatherDataProviderFallbackTest extends TestCase
{
    public function testLiveFetchFailureFallsBackToDeterministicForecastsAndLogsOneWarning(): void
    {
        $failingClient = new MockHttpClient(
            static fn (): never => throw new TransportException('Open-Meteo unreachable.'),
        );
        $logger = new NullLoggerSpy();
        $source = new OpenMeteoForecastSource($failingClient, new ArrayAdapter(), $logger);

        $provider = new WeatherDataProvider($this->realDoctrineProvider(), $source, $logger);

        $forecasts = $provider->getForecasts();

        self::assertCount(70, $forecasts);
        self::assertSame('Paris', $forecasts[0]->city);

        $warnings = array_values(array_filter(
            $logger->records,
            static fn (array $record): bool => 'warning' === $record['level'],
        ));
        self::assertCount(1, $warnings, 'Exactly one warning must be logged on live fetch failure.');
    }

    public function testPersistAndRemoveOverlayOnTopOfLiveLoadedForecasts(): void
    {
        $mockClient = new MockHttpClient([
            new MockResponse((string) file_get_contents(__DIR__ . '/../Fixtures/weather/open-meteo-forecast.json')),
        ]);
        $source = new OpenMeteoForecastSource($mockClient, new ArrayAdapter(), new NullLoggerSpy());
        $provider = new WeatherDataProvider($this->realDoctrineProvider(), $source, new NullLoggerSpy());

        self::assertCount(70, $provider->getForecasts());

        $newForecast = new WeatherForecast(
            id: 9999,
            city: 'TestCity',
            country: 'Nowhere',
            date: new \DateTimeImmutable('2026-01-01'),
            minTemp: 1.0,
            maxTemp: 2.0,
            condition: WeatherCondition::Sunny,
            humidity: 50,
            windSpeed: 3.0,
        );

        $provider->persist($newForecast);

        self::assertSame(71, $provider->countWeatherForecasts());
        self::assertSame($newForecast, $provider->findOne(WeatherForecast::class, 9999));

        $provider->remove($newForecast);

        self::assertSame(70, $provider->countWeatherForecasts());
        self::assertNull($provider->findOne(WeatherForecast::class, 9999));
    }

    private function realDoctrineProvider(): DoctrineOrmDataProvider
    {
        return new DoctrineOrmDataProvider($this->createStub(EntityManagerInterface::class));
    }
}

/**
 * @internal
 */
final class NullLoggerSpy extends AbstractLogger
{
    /** @var list<array{level: mixed, message: string|\Stringable}> */
    public array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => $message];
    }
}
