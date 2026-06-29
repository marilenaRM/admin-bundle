<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

/**
 * Proves that a custom DataProviderInterface implementation can replace
 * DoctrineOrmDataProvider — the interface contract is fully fulfillable
 * without Doctrine ORM.
 */
final class CustomDataProviderTest extends TestCase
{
    private InMemoryDataProvider $provider;

    protected function setUp(): void
    {
        $this->provider = new InMemoryDataProvider();
    }

    public function testImplementsDataProviderInterface(): void
    {
        self::assertInstanceOf(DataProviderInterface::class, $this->provider);
    }

    public function testPersistAndFlushStoreRecord(): void
    {
        $record = new \stdClass();
        $record->id = 1;

        $this->provider->persist($record);
        $this->provider->flush();

        $found = $this->provider->findOne(\stdClass::class, 1);
        self::assertSame($record, $found);
    }

    public function testFindOneReturnsNullWhenNotFound(): void
    {
        $result = $this->provider->findOne(\stdClass::class, 999);

        self::assertNull($result);
    }

    public function testCountCollectionReturnsCorrectCount(): void
    {
        $query = $this->createMock(DataQueryInterface::class);
        $query->method('getResourceClass')->willReturn(\stdClass::class);

        for ($i = 0; $i < 3; $i++) {
            $record = new \stdClass();
            $record->id = $i;
            $this->provider->persist($record);
        }
        $this->provider->flush();

        self::assertSame(3, $this->provider->countCollection($query));
    }

    public function testFindCollectionReturnsPersisted(): void
    {
        $query = $this->createMock(DataQueryInterface::class);
        $query->method('getResourceClass')->willReturn(\stdClass::class);

        $record = new \stdClass();
        $record->id = 42;
        $this->provider->persist($record);
        $this->provider->flush();

        $results = iterator_to_array($this->provider->findCollection($query));

        self::assertCount(1, $results);
        self::assertSame($record, $results[0]);
    }

    public function testRemoveDeletesRecord(): void
    {
        $record = new \stdClass();
        $record->id = 5;
        $this->provider->persist($record);
        $this->provider->flush();

        $this->provider->remove($record);
        $this->provider->flush();

        $query = $this->createMock(DataQueryInterface::class);
        $query->method('getResourceClass')->willReturn(\stdClass::class);

        self::assertSame(0, $this->provider->countCollection($query));
        self::assertNull($this->provider->findOne(\stdClass::class, 5));
    }
}

/**
 * Minimal in-memory DataProviderInterface implementation for testing.
 *
 * Demonstrates that any persistence layer can back the admin bundle
 * by implementing this interface — no Doctrine ORM required.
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
        return $this->store[$query->getResourceClass()] ?? [];
    }

    public function countCollection(DataQueryInterface $query): int
    {
        return \count($this->store[$query->getResourceClass()] ?? []);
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
