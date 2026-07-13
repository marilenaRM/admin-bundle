<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

/**
 * Minimal in-memory DataProviderInterface implementation for testing.
 *
 * Demonstrates that any persistence layer can back the admin bundle
 * by implementing DataProviderInterface — no Doctrine ORM required.
 *
 * @internal
 */
final class InMemoryDataProvider implements DataProviderInterface
{
    /** @var array<string, list<object>> */
    private array $store = [];

    /** @var list<object> */
    private array $pending = [];

    /** @var list<object> */
    private array $removed = [];

    public function findCollection(DataQueryInterface $query): iterable
    {
        $records = $this->store[$query->getResourceClass()] ?? [];

        if ($query instanceof InMemoryDataQuery) {
            return array_values(array_filter($records, static fn (object $record): bool => $query->matches($record)));
        }

        return $records;
    }

    public function countCollection(DataQueryInterface $query): int
    {
        $records = $this->store[$query->getResourceClass()] ?? [];

        if ($query instanceof InMemoryDataQuery) {
            return \count(array_filter($records, static fn (object $record): bool => $query->matches($record)));
        }

        return \count($records);
    }

    public function findOne(string $resourceClass, mixed $id): ?object
    {
        foreach ($this->store[$resourceClass] ?? [] as $record) {
            if (isset($record->id) && $record->id === $id) {
                return $record;
            }
        }

        return null;
    }

    public function persist(object $record): void
    {
        $this->pending[] = $record;
    }

    public function remove(object $record): void
    {
        $this->removed[] = $record;
    }

    public function flush(): void
    {
        foreach ($this->pending as $record) {
            $class = $record::class;
            $this->store[$class][] = $record;
        }

        foreach ($this->removed as $record) {
            $class = $record::class;
            $this->store[$class] = array_values(
                array_filter(
                    $this->store[$class] ?? [],
                    static fn (object $r): bool => $r !== $record,
                )
            );
        }

        $this->pending = [];
        $this->removed = [];
    }
}
