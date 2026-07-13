<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider;

/**
 * Contract for ORM-agnostic data access.
 *
 * Implementations bridge the admin bundle to any persistence layer
 * (Doctrine ORM, Cycle ORM, Eloquent, etc.) without coupling bundle
 * code to a specific ORM.
 */
interface DataProviderInterface
{
    /**
     * Returns a collection of records matching the given query.
     *
     * @return iterable<object>
     */
    public function findCollection(DataQueryInterface $query): iterable;

    /**
     * Counts the total number of records matching the given query,
     * ignoring pagination constraints.
     */
    public function countCollection(DataQueryInterface $query): int;

    /**
     * Finds a single record by its identifier, or returns null if not found.
     */
    public function findOne(string $resourceClass, mixed $id): ?object;

    /**
     * Persists a new or updated record into the underlying storage.
     */
    public function persist(object $record): void;

    /**
     * Schedules a record for removal from the underlying storage.
     */
    public function remove(object $record): void;

    /**
     * Flushes any pending writes to the underlying storage.
     */
    public function flush(): void;

    /**
     * Returns schema introspection for the given resource class, so ORM-agnostic
     * consumers can validate field names and identifiers without depending on
     * Doctrine's ClassMetadata.
     */
    public function getResourceMetadata(string $resourceClass): ResourceMetadataInterface;
}
