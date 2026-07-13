<?php

declare(strict_types=1);

namespace App\Weather;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider;
use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;

/**
 * In-memory DataProvider for WeatherForecast DTOs.
 *
 * Registered as the global DataProviderInterface alias. Handles WeatherForecast
 * queries in memory and delegates everything else to DoctrineOrmDataProvider.
 *
 * Constraint: A single alias cannot dispatch per-resource — a future ticket
 * (BKL-230) should introduce a per-resource DataProvider registry to avoid
 * this global registration approach.
 */
final class WeatherDataProvider implements DataProviderInterface
{
    /**
     * Number of forecast days generated per city (BKL-263).
     */
    public const FORECAST_HORIZON_DAYS = 7;

    /** @var list<WeatherForecast> */
    private array $forecasts;

    /** Pending list criteria set by WeatherResource before each list/count call. */
    private array $pendingCriteria = [];

    public function __construct(
        private readonly DoctrineOrmDataProvider $doctrineProvider,
    ) {
        $this->forecasts = self::buildInitialForecasts();
    }

    public function setWeatherCriteria(array $criteria): void
    {
        $this->pendingCriteria = $criteria;
    }

    public function countWeatherForecasts(): int
    {
        return count($this->forecasts);
    }

    /**
     * Returns the full in-memory forecast horizon, unfiltered and unsorted.
     *
     * Used by dashboard widgets (BKL-263) that aggregate across every forecast —
     * e.g. average temperature per day, wettest/windiest city — rather than the
     * paginated/filtered slice served by findCollection().
     *
     * @return list<WeatherForecast>
     */
    public function getForecasts(): array
    {
        return $this->forecasts;
    }

    /** @inheritDoc */
    public function findCollection(DataQueryInterface $query): iterable
    {
        if ($query instanceof DoctrineDataQuery && [] === $query->getQueryBuilder()->getRootEntities()) {
            $filtered = $this->applyInMemoryFilter($this->pendingCriteria);
            $page = $query->getPage();
            $perPage = $query->getItemsPerPage();
            $offset = ($page - 1) * $perPage;

            return array_slice($filtered, $offset, $perPage);
        }

        return $this->doctrineProvider->findCollection($query);
    }

    /** @inheritDoc */
    public function countCollection(DataQueryInterface $query): int
    {
        if ($query instanceof DoctrineDataQuery && [] === $query->getQueryBuilder()->getRootEntities()) {
            return count($this->applyInMemoryFilter($this->pendingCriteria));
        }

        return $this->doctrineProvider->countCollection($query);
    }

    /** @inheritDoc */
    public function findOne(string $resourceClass, mixed $id): ?object
    {
        if ($resourceClass === WeatherForecast::class) {
            $intId = (int) $id;
            foreach ($this->forecasts as $forecast) {
                if ($forecast->id === $intId) {
                    return $forecast;
                }
            }

            return null;
        }

        return $this->doctrineProvider->findOne($resourceClass, $id);
    }

    /** @inheritDoc */
    public function persist(object $record): void
    {
        if ($record instanceof WeatherForecast) {
            $this->forecasts[] = $record;

            return;
        }

        $this->doctrineProvider->persist($record);
    }

    /** @inheritDoc */
    public function remove(object $record): void
    {
        if ($record instanceof WeatherForecast) {
            $this->forecasts = array_values(
                array_filter($this->forecasts, static fn (WeatherForecast $f): bool => $f->id !== $record->id)
            );

            return;
        }

        $this->doctrineProvider->remove($record);
    }

    /** @inheritDoc */
    public function flush(): void
    {
        $this->doctrineProvider->flush();
    }

    /** @inheritDoc */
    public function getResourceMetadata(string $resourceClass): ResourceMetadataInterface
    {
        if ($resourceClass === WeatherForecast::class) {
            return new class () implements ResourceMetadataInterface {
                public function getFieldNames(): array
                {
                    return ['id', 'city', 'country', 'date', 'minTemp', 'maxTemp', 'condition', 'humidity', 'windSpeed'];
                }

                public function getIdentifierFieldNames(): array
                {
                    return ['id'];
                }

                public function getAssociationTargetClass(string $field): string
                {
                    throw new \InvalidArgumentException(\sprintf('Field "%s" is not a mapped association.', $field));
                }

                public function isAssociation(string $field): bool
                {
                    return false;
                }

                public function isNullable(string $field): bool
                {
                    return false;
                }

                public function isTextSearchable(string $field): bool
                {
                    // Only city/country are plain text; id/humidity are int, minTemp/
                    // maxTemp/windSpeed are float, date is a DateTimeImmutable, and
                    // condition is a backed enum — none are LIKE/Contains-searchable.
                    return \in_array($field, ['city', 'country'], true);
                }
            };
        }

        return $this->doctrineProvider->getResourceMetadata($resourceClass);
    }

    /**
     * Applies in-memory search, filter, and sort based on the pending criteria.
     *
     * @return list<WeatherForecast>
     */
    private function applyInMemoryFilter(array $criteria): array
    {
        $results = $this->forecasts;

        // Full-text search on city and country
        $q = trim($criteria['q'] ?? '');
        if ($q !== '') {
            $ql = mb_strtolower($q);
            $results = array_values(array_filter(
                $results,
                static fn (WeatherForecast $f): bool =>
                    str_contains(mb_strtolower($f->city), $ql) ||
                    str_contains(mb_strtolower($f->country), $ql),
            ));
        }

        // Filters
        $filters = $criteria['filters'] ?? [];

        $conditionFilter = (string) ($filters['condition'] ?? '');
        if ($conditionFilter !== '') {
            $results = array_values(array_filter(
                $results,
                static fn (WeatherForecast $f): bool => $f->condition->value === $conditionFilter,
            ));
        }

        $cityFilter = trim((string) ($filters['city'] ?? ''));
        if ($cityFilter !== '') {
            $cityLower = mb_strtolower($cityFilter);
            $results = array_values(array_filter(
                $results,
                static fn (WeatherForecast $f): bool => str_contains(mb_strtolower($f->city), $cityLower),
            ));
        }

        // Sort
        $sort = (string) ($criteria['sort'] ?? '');
        $dir = strtoupper((string) ($criteria['dir'] ?? 'ASC')) === 'DESC' ? -1 : 1;

        if ($sort !== '' && count($results) > 0 && property_exists($results[0], $sort)) {
            usort($results, static function (WeatherForecast $a, WeatherForecast $b) use ($sort, $dir): int {
                $va = $a->$sort;
                $vb = $b->$sort;

                if ($va instanceof \DateTimeInterface && $vb instanceof \DateTimeInterface) {
                    return ($va <=> $vb) * $dir;
                }

                if ($va instanceof \BackedEnum && $vb instanceof \BackedEnum) {
                    return strcmp($va->value, $vb->value) * $dir;
                }

                if (is_float($va) || is_int($va)) {
                    return ($va <=> $vb) * $dir;
                }

                return strcmp((string) $va, (string) $vb) * $dir;
            });
        } else {
            // Default: sort by id DESC
            usort($results, static fn (WeatherForecast $a, WeatherForecast $b): int => $b->id - $a->id);
        }

        return array_values($results);
    }

    /**
     * Builds a 7-day forecast horizon for each of 10 cities (70 entries total).
     *
     * Each city has a plausible seasonal base temperature (Mediterranean cities run
     * warmer than Nordic ones); a deterministic day-by-day oscillation is layered on
     * top so the horizon looks like a real multi-day forecast rather than a flat
     * line. Humidity, wind speed, and condition are all derived from that same
     * oscillation so they stay internally consistent (e.g. a cold, wet day gets
     * higher humidity/wind and a Rainy/Stormy/Snowy condition, a warm, dry day gets
     * lower humidity/wind and Sunny/Cloudy). No randomness is used, so the fixture
     * set is fully deterministic across requests and test runs.
     *
     * @return list<WeatherForecast>
     */
    private static function buildInitialForecasts(): array
    {
        $today = new \DateTimeImmutable('today');

        // city, country, seasonal base max temperature (°C), diurnal range (°C)
        $cities = [
            ['Paris', 'France', 18.0, 8.0],
            ['London', 'United Kingdom', 15.0, 6.0],
            ['Madrid', 'Spain', 27.0, 12.0],
            ['Berlin', 'Germany', 16.0, 8.0],
            ['Rome', 'Italy', 25.0, 10.0],
            ['Amsterdam', 'Netherlands', 14.0, 6.0],
            ['Brussels', 'Belgium', 15.0, 7.0],
            ['Stockholm', 'Sweden', 4.0, 7.0],
            ['Lisbon', 'Portugal', 23.0, 9.0],
            ['Athens', 'Greece', 29.0, 11.0],
        ];

        $forecasts = [];
        $id = 1;

        foreach ($cities as $cityIndex => [$city, $country, $baseMaxTemp, $diurnalRange]) {
            // Per-city phase offset so the 10 horizons don't oscillate in lockstep.
            $phase = $cityIndex * 0.9;

            for ($day = 0; $day < self::FORECAST_HORIZON_DAYS; ++$day) {
                $date = $today->modify(sprintf('+%d days', $day));

                // Deterministic oscillation in [-1, 1]: a slow wave across the full
                // horizon plus a faster one, so consecutive days vary realistically
                // instead of following a single flat sine.
                $oscillation = 0.7 * cos(($day / self::FORECAST_HORIZON_DAYS) * 2 * M_PI + $phase)
                    + 0.3 * sin(($day / 3.5) * M_PI + $phase);
                $oscillation = max(-1.0, min(1.0, $oscillation));

                $maxTemp = round($baseMaxTemp + $oscillation * 5.0, 1);
                $minTemp = round($maxTemp - $diurnalRange, 1);

                // Colder/wetter days trend toward Snowy/Stormy/Rainy, warmer/drier
                // days trend toward Sunny/Cloudy — condition follows the same signal
                // used for temperature so the fixture stays internally coherent.
                $condition = match (true) {
                    $maxTemp <= 2.0 => WeatherCondition::Snowy,
                    $oscillation <= -0.55 => WeatherCondition::Stormy,
                    $oscillation <= -0.15 => WeatherCondition::Rainy,
                    $oscillation <= 0.35 => WeatherCondition::Cloudy,
                    default => WeatherCondition::Sunny,
                };

                // Humidity and wind rise as the oscillation drops (wetter/stormier days).
                $humidity = (int) round(70 - $oscillation * 25);
                $windSpeed = round(13.0 - $oscillation * 8.0, 1);

                $forecasts[] = new WeatherForecast(
                    id: $id++,
                    city: $city,
                    country: $country,
                    date: $date,
                    minTemp: $minTemp,
                    maxTemp: $maxTemp,
                    condition: $condition,
                    humidity: $humidity,
                    windSpeed: $windSpeed,
                );
            }
        }

        return $forecasts;
    }
}
