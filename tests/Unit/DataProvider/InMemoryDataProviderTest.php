<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataProvider;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

/**
 * Unit tests for the InMemoryDataProvider test fixture.
 *
 * Validates that the fixture itself behaves correctly so that tests
 * relying on it are not silently broken by a faulty implementation.
 */
final class InMemoryDataProviderTest extends TestCase
{
    private InMemoryDataProvider $provider;

    protected function setUp(): void
    {
        $this->provider = new InMemoryDataProvider();
    }

    // -------------------------------------------------------------------------
    // findCollection / countCollection — empty store
    // -------------------------------------------------------------------------

    public function testFindCollectionReturnsEmptyIterableForUnknownClass(): void
    {
        $query = $this->queryFor(\stdClass::class);

        $results = iterator_to_array($this->provider->findCollection($query));

        self::assertSame([], $results);
    }

    public function testCountCollectionReturnsZeroForUnknownClass(): void
    {
        $query = $this->queryFor(\stdClass::class);

        self::assertSame(0, $this->provider->countCollection($query));
    }

    // -------------------------------------------------------------------------
    // persist + flush
    // -------------------------------------------------------------------------

    public function testPersistBeforeFlushDoesNotMakeRecordFindable(): void
    {
        $record = $this->record(1);

        $this->provider->persist($record);

        self::assertNull($this->provider->findOne(\stdClass::class, 1));
    }

    public function testFlushMovesPendingRecordsToStore(): void
    {
        $a = $this->record(1);
        $b = $this->record(2);

        $this->provider->persist($a);
        $this->provider->persist($b);
        $this->provider->flush();

        self::assertSame($a, $this->provider->findOne(\stdClass::class, 1));
        self::assertSame($b, $this->provider->findOne(\stdClass::class, 2));
    }

    public function testFlushClearsPendingListSoDoubleFlushIsIdempotent(): void
    {
        $record = $this->record(1);
        $this->provider->persist($record);
        $this->provider->flush();

        // Second flush must not duplicate the record.
        $this->provider->flush();

        $query = $this->queryFor(\stdClass::class);
        self::assertSame(1, $this->provider->countCollection($query));
    }

    // -------------------------------------------------------------------------
    // remove + flush
    // -------------------------------------------------------------------------

    public function testRemoveBeforeFlushDoesNotDeleteRecord(): void
    {
        $record = $this->record(1);
        $this->provider->persist($record);
        $this->provider->flush();

        $this->provider->remove($record);

        // Still findable until flush.
        self::assertSame($record, $this->provider->findOne(\stdClass::class, 1));
    }

    public function testFlushAppliesRemoval(): void
    {
        $record = $this->record(1);
        $this->provider->persist($record);
        $this->provider->flush();

        $this->provider->remove($record);
        $this->provider->flush();

        self::assertNull($this->provider->findOne(\stdClass::class, 1));
    }

    public function testFlushClearsRemovedListSoDoubleRemoveFlushIsIdempotent(): void
    {
        $record = $this->record(1);
        $this->provider->persist($record);
        $this->provider->flush();

        $this->provider->remove($record);
        $this->provider->flush();

        // Calling flush again must not throw.
        $this->provider->flush();

        self::assertNull($this->provider->findOne(\stdClass::class, 1));
    }

    // -------------------------------------------------------------------------
    // Multiple resource classes do not interfere
    // -------------------------------------------------------------------------

    public function testDifferentClassesAreStoredSeparately(): void
    {
        $stdRecord = $this->record(1);

        $other = new class () {
            public int $id = 1;
        };

        $this->provider->persist($stdRecord);
        $this->provider->persist($other);
        $this->provider->flush();

        $stdQuery = $this->queryFor(\stdClass::class);
        $otherQuery = $this->queryFor($other::class);

        self::assertSame(1, $this->provider->countCollection($stdQuery));
        self::assertSame(1, $this->provider->countCollection($otherQuery));
        self::assertSame($stdRecord, $this->provider->findOne(\stdClass::class, 1));
    }

    // -------------------------------------------------------------------------
    // findOne — identity by reference
    // -------------------------------------------------------------------------

    public function testFindOneReturnsNullWhenIdDoesNotMatch(): void
    {
        $record = $this->record(1);
        $this->provider->persist($record);
        $this->provider->flush();

        self::assertNull($this->provider->findOne(\stdClass::class, 99));
    }

    // -------------------------------------------------------------------------
    // GenericDataQuery execution: filter + sort + pagination (BKL-266)
    // -------------------------------------------------------------------------

    public function testFindCollectionFiltersUsingWhereExpression(): void
    {
        $this->seedRecords(3);

        $query = new InMemoryDataQuery(InMemoryDataProviderTestRecord::class);
        $query->where(new Comparison('score', Operator::GreaterThan, 10));

        $results = iterator_to_array($this->provider->findCollection($query));

        self::assertCount(1, $results);
        self::assertSame(20, $results[0]->score);
    }

    public function testFindCollectionAppliesSortDescending(): void
    {
        $this->seedRecords(3);

        $query = new InMemoryDataQuery(InMemoryDataProviderTestRecord::class);
        $query->addSort('e.score', 'DESC');

        $results = array_values(iterator_to_array($this->provider->findCollection($query)));

        self::assertSame([20, 10, 0], array_map(static fn (InMemoryDataProviderTestRecord $r): int => $r->score, $results));
    }

    public function testFindCollectionAppliesSortAscending(): void
    {
        $this->seedRecords(3);

        $query = new InMemoryDataQuery(InMemoryDataProviderTestRecord::class);
        $query->addSort('e.score', 'ASC');

        $results = array_values(iterator_to_array($this->provider->findCollection($query)));

        self::assertSame([0, 10, 20], array_map(static fn (InMemoryDataProviderTestRecord $r): int => $r->score, $results));
    }

    public function testSetPageLimitsFindCollectionButCountCollectionReturnsFullFilteredCount(): void
    {
        $this->seedRecords(5);

        $query = new InMemoryDataQuery(InMemoryDataProviderTestRecord::class);
        $query->addSort('e.score', 'ASC');
        $query->setPage(1, 2);

        $results = array_values(iterator_to_array($this->provider->findCollection($query)));

        self::assertCount(2, $results);
        self::assertSame(5, $this->provider->countCollection($query));
    }

    public function testFindCollectionReturnsSecondPage(): void
    {
        $this->seedRecords(5);

        $query = new InMemoryDataQuery(InMemoryDataProviderTestRecord::class);
        $query->addSort('e.score', 'ASC');
        $query->setPage(2, 2);

        $results = array_values(iterator_to_array($this->provider->findCollection($query)));

        self::assertSame([20, 30], array_map(static fn (InMemoryDataProviderTestRecord $r): int => $r->score, $results));
    }

    public function testGetResourceMetadataReturnsPublicPropertyNamesOfStoredRecord(): void
    {
        $this->seedRecords(1);

        $fieldNames = $this->provider->getResourceMetadata(InMemoryDataProviderTestRecord::class)->getFieldNames();

        self::assertContains('id', $fieldNames);
        self::assertContains('score', $fieldNames);
    }

    public function testGetResourceMetadataReturnsEmptyFieldNamesWhenStoreIsEmpty(): void
    {
        self::assertSame([], $this->provider->getResourceMetadata(InMemoryDataProviderTestRecord::class)->getFieldNames());
    }

    /**
     * Seeds $count InMemoryDataProviderTestRecord instances with score = 0, 10, 20, ...
     */
    private function seedRecords(int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $this->provider->persist(new InMemoryDataProviderTestRecord($i + 1, $i * 10));
        }
        $this->provider->flush();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function record(int $id): \stdClass
    {
        $r = new \stdClass();
        $r->id = $id;

        return $r;
    }

    private function queryFor(string $class): DataQueryInterface
    {
        $query = $this->createMock(DataQueryInterface::class);
        $query->method('getResourceClass')->willReturn($class);

        return $query;
    }
}

/**
 * Local fixture record with a numeric field, used to exercise sort execution.
 *
 * @internal
 */
final class InMemoryDataProviderTestRecord
{
    public function __construct(
        public int $id,
        public int $score,
    ) {
    }
}
