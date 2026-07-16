<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use App\Weather\OpenMeteoForecastSource;
use App\Weather\WeatherCondition;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BKL-274 perimeter C — network-free proof of OpenMeteoForecastSource's
 * WMO-to-WeatherCondition mapping, response-to-DTO field mapping, and
 * cache-backed fetchForecasts() behavior, exercised against a recorded
 * Open-Meteo fixture (see tests/Fixtures/weather/open-meteo-forecast.json).
 */
final class OpenMeteoForecastSourceTest extends TestCase
{
    private const FIXTURE_PATH = __DIR__ . '/../Fixtures/weather/open-meteo-forecast.json';

    public function testFetchForecastsReturnsSeventyRecordsInCityBlockOrder(): void
    {
        $forecasts = $this->buildSource()->fetchForecasts();

        self::assertCount(70, $forecasts);

        $expectedCities = [
            'Paris', 'London', 'Madrid', 'Berlin', 'Rome',
            'Amsterdam', 'Brussels', 'Stockholm', 'Lisbon', 'Athens',
        ];

        foreach ($expectedCities as $cityIndex => $city) {
            for ($day = 0; $day < 7; ++$day) {
                self::assertSame(
                    $city,
                    $forecasts[$cityIndex * 7 + $day]->city,
                    \sprintf('Forecast at offset %d must belong to city block "%s".', $cityIndex * 7 + $day, $city),
                );
            }
        }
    }

    public function testParisDayZeroFieldsMatchLiteralFixtureValues(): void
    {
        $forecasts = $this->buildSource()->fetchForecasts();
        $parisDay0 = $forecasts[0];

        self::assertSame('Paris', $parisDay0->city);
        self::assertSame('France', $parisDay0->country);
        self::assertEquals(new \DateTimeImmutable('2026-07-16'), $parisDay0->date);
        self::assertSame(20.8, $parisDay0->minTemp);
        self::assertSame(33.2, $parisDay0->maxTemp);
        self::assertSame(39, $parisDay0->humidity);
        self::assertSame(16.6, $parisDay0->windSpeed);
    }

    public function testWmoWeatherCodesMapToExpectedConditionsIncludingDefaultArm(): void
    {
        $forecasts = $this->buildSource()->fetchForecasts();

        // Planted (cityIndex, dayIndex) => weather_code combinations covering
        // every match arm of OpenMeteoForecastSource::conditionFromWmo(),
        // including the out-of-range default fallback (Athens day 0, code 100).
        $plants = [
            // Madrid (cityIndex 2) day 1: code 0 => Sunny.
            [2 * 7 + 1, WeatherCondition::Sunny],
            // Paris (cityIndex 0) day 0: code 3 => Cloudy.
            [0 * 7 + 0, WeatherCondition::Cloudy],
            // Paris (cityIndex 0) day 1: code 80 => Rainy.
            [0 * 7 + 1, WeatherCondition::Rainy],
            // Stockholm (cityIndex 7) day 3: code 71 => Snowy.
            [7 * 7 + 3, WeatherCondition::Snowy],
            // Berlin (cityIndex 3) day 1: code 96 => Stormy.
            [3 * 7 + 1, WeatherCondition::Stormy],
            // Athens (cityIndex 9) day 0: code 100, out of range => default Cloudy.
            [9 * 7 + 0, WeatherCondition::Cloudy],
        ];

        foreach ($plants as [$offset, $expectedCondition]) {
            self::assertSame(
                $expectedCondition,
                $forecasts[$offset]->condition,
                \sprintf('Forecast at offset %d must map to %s.', $offset, $expectedCondition->name),
            );
        }
    }

    public function testForecastIdsAreSequentialAndStableAcrossCityBlocks(): void
    {
        $forecasts = $this->buildSource()->fetchForecasts();

        self::assertSame(1, $forecasts[0]->id, 'First Paris forecast must have id 1.');
        self::assertSame(8, $forecasts[7]->id, 'First London forecast must have id 8.');

        foreach ($forecasts as $index => $forecast) {
            self::assertSame($index + 1, $forecast->id);
        }
    }

    public function testFetchForecastsIsCachedAndOnlyHitsTheClientOnce(): void
    {
        $mockClient = new MockHttpClient([
            new MockResponse((string) file_get_contents(self::FIXTURE_PATH)),
        ]);
        $source = new OpenMeteoForecastSource($mockClient, new ArrayAdapter(), new NullLogger());

        $first = $source->fetchForecasts();
        $second = $source->fetchForecasts();

        self::assertEquals($first, $second);
        self::assertSame(1, $mockClient->getRequestsCount());
    }

    private function buildSource(): OpenMeteoForecastSource
    {
        $mockClient = new MockHttpClient([
            new MockResponse((string) file_get_contents(self::FIXTURE_PATH)),
        ]);

        return new OpenMeteoForecastSource($mockClient, new ArrayAdapter(), new NullLogger());
    }
}
