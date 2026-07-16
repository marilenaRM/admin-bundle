<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator;
use Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface;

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

        if ($query instanceof GenericDataQuery) {
            $filtered = array_values(array_filter($records, static fn (object $record): bool => InMemoryCriteriaEvaluator::matches($query, $record)));
            $sorted = $this->applySorts($filtered, $query);

            $offset = ($query->getPage() - 1) * $query->getItemsPerPage();

            return array_values(array_slice($sorted, $offset, $query->getItemsPerPage()));
        }

        return $records;
    }

    public function countCollection(DataQueryInterface $query): int
    {
        $records = $this->store[$query->getResourceClass()] ?? [];

        if ($query instanceof GenericDataQuery) {
            return \count(array_filter($records, static fn (object $record): bool => InMemoryCriteriaEvaluator::matches($query, $record)));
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

    public function getResourceMetadata(string $resourceClass): ResourceMetadataInterface
    {
        $first = $this->store[$resourceClass][0] ?? null;

        if ($first === null) {
            return new InMemoryResourceMetadata([]);
        }

        $properties = (new \ReflectionObject($first))->getProperties(\ReflectionProperty::IS_PUBLIC);

        $fieldNames = array_map(
            static fn (\ReflectionProperty $property): string => $property->getName(),
            $properties,
        );

        // BKL-267: only a `string`-typed property (nullable or not — Doctrine's
        // getTypeOfField() ignores nullability too) is text-searchable, mirroring
        // DoctrineResourceMetadata restricting to the 'string'/'text' column types.
        // int/bool/DateTime/enum/union properties are excluded.
        $textFieldNames = array_values(array_map(
            static fn (\ReflectionProperty $property): string => $property->getName(),
            array_filter(
                $properties,
                static function (\ReflectionProperty $property): bool {
                    $type = $property->getType();

                    return $type instanceof \ReflectionNamedType && $type->getName() === 'string';
                },
            ),
        ));

        return new InMemoryResourceMetadata($fieldNames, textFieldNames: $textFieldNames);
    }

    /**
     * @param list<object> $records
     *
     * @return list<object>
     */
    private function applySorts(array $records, GenericDataQuery $query): array
    {
        return InMemoryCriteriaEvaluator::sort($query, $records);
    }
}
