<?php

declare(strict_types=1);

namespace App\Weather;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider;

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
     * Builds the initial set of 20 forecast fixtures covering 5 conditions and 7 cities.
     *
     * @return list<WeatherForecast>
     */
    private static function buildInitialForecasts(): array
    {
        $today = new \DateTimeImmutable('today');
        $cities = [
            ['Paris', 'France'],
            ['London', 'United Kingdom'],
            ['Madrid', 'Spain'],
            ['Berlin', 'Germany'],
            ['Rome', 'Italy'],
            ['Amsterdam', 'Netherlands'],
            ['Brussels', 'Belgium'],
        ];
        $conditions = WeatherCondition::cases();

        $forecasts = [];
        $id = 1;

        // 20 entries: iterate over cities and conditions
        for ($i = 0; $i < 20; $i++) {
            [$city, $country] = $cities[$i % count($cities)];
            $condition = $conditions[$i % count($conditions)];
            $date = $today->modify(sprintf('+%d days', $i % 7));

            $forecasts[] = new WeatherForecast(
                id: $id++,
                city: $city,
                country: $country,
                date: $date,
                minTemp: round(5.0 + ($i * 1.3) % 20, 1),
                maxTemp: round(15.0 + ($i * 1.7) % 20, 1),
                condition: $condition,
                humidity: 40 + ($i * 3) % 50,
                windSpeed: round(5.0 + ($i * 2.1) % 30, 1),
            );
        }

        return $forecasts;
    }
}
