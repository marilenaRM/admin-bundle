<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

/**
 * Proves that simple filters can be applied and evaluated entirely in memory
 * via the neutral criteria API — no database, no Doctrine. It also documents the
 * "simple filters only" limit: association / collection criteria are rejected.
 */
final class NeutralApplicationTest extends TestCase
{
    /**
     * @return list<object{name: string, price: string, active: bool, status: string}>
     */
    private function sampleRecords(): array
    {
        return [
            new class('Foo', '15', true, 'a') {
                public function __construct(
                    public string $name,
                    public string $price,
                    public bool $active,
                    public string $status,
                ) {
                }
            },
            new class('Bar', '5', false, 'b') {
                public function __construct(
                    public string $name,
                    public string $price,
                    public bool $active,
                    public string $status,
                ) {
                }
            },
            new class('Boot', '250', true, 'c') {
                public function __construct(
                    public string $name,
                    public string $price,
                    public bool $active,
                    public string $status,
                ) {
                }
            },
            new class('Baz', '200', false, 'a') {
                public function __construct(
                    public string $name,
                    public string $price,
                    public bool $active,
                    public string $status,
                ) {
                }
            },
        ];
    }

    /**
     * @return list<string>
     */
    private function matchingNames(InMemoryDataQuery $query): array
    {
        $names = [];
        foreach ($this->sampleRecords() as $record) {
            if ($query->matches($record)) {
                $names[] = $record->name;
            }
        }

        return $names;
    }

    public function testTextFilterMatchesCaseInsensitiveSubstring(): void
    {
        $query = new InMemoryDataQuery();
        TextFilter::make('name')->apply($query, 'oo');

        // 'Foo' and 'Boot' contain "oo"; 'Bar' and 'Baz' do not.
        self::assertSame(['Foo', 'Boot'], $this->matchingNames($query));
    }

    public function testBooleanFilterMatchesActiveRecords(): void
    {
        $query = new InMemoryDataQuery();
        \Sensiolabs\LumineAdminBundle\Filter\BooleanFilter::make('active')->apply($query, '1');

        self::assertSame(['Foo', 'Boot'], $this->matchingNames($query));
    }

    public function testSelectFilterSingleMatchesExactValue(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('status')->apply($query, 'a');

        self::assertSame(['Foo', 'Baz'], $this->matchingNames($query));
    }

    public function testSelectFilterMultipleMatchesAnyValue(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('status')->multiple()->apply($query, ['a', 'b']);

        self::assertSame(['Foo', 'Bar', 'Baz'], $this->matchingNames($query));
    }

    public function testNumberRangeFilterKeepsValuesWithinBounds(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, ['min' => '10', 'max' => '200']);

        // '15' and '200' are within [10, 200]; '5' and '250' are outside.
        self::assertSame(['Foo', 'Baz'], $this->matchingNames($query));
    }

    public function testEntityFilterAssociationCriteriaAreRejected(): void
    {
        $query = new InMemoryDataQuery();
        EntityFilter::make('category')->apply($query, 3);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('not supported by the in-memory query');

        $query->matches($this->sampleRecords()[0]);
    }

    public function testCollectionFilterCriteriaAreRejected(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('tags')->asCollectionRelation()->apply($query, 'x');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('not supported by the in-memory query');

        $query->matches($this->sampleRecords()[0]);
    }
}
