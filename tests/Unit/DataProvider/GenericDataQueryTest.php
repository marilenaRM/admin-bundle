<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;

/**
 * Unit tests for GenericDataQuery, the ORM-agnostic DataQueryInterface implementation.
 */
final class GenericDataQueryTest extends TestCase
{
    public function testImplementsDataQueryInterface(): void
    {
        $query = new GenericDataQuery();

        self::assertInstanceOf(DataQueryInterface::class, $query);
    }

    public function testGetResourceClassAndAliasEchoConstructorArguments(): void
    {
        $query = new GenericDataQuery('App\\Entity\\Product', 'p');

        self::assertSame('App\\Entity\\Product', $query->getResourceClass());
        self::assertSame('p', $query->getAlias());
    }

    public function testDefaultConstructorArguments(): void
    {
        $query = new GenericDataQuery();

        self::assertSame('', $query->getResourceClass());
        self::assertSame('e', $query->getAlias());
    }

    public function testWhereAccumulatesExpressionsReadableViaGetExpressions(): void
    {
        $query = new GenericDataQuery();
        $first = new Comparison('e.name', Operator::Equal, 'foo');
        $second = new Comparison('e.age', Operator::GreaterThan, 18);

        $query->where($first);
        $query->where($second);

        self::assertSame([$first, $second], $query->getExpressions());
    }

    public function testWhereReturnsSelf(): void
    {
        $query = new GenericDataQuery();

        self::assertSame($query, $query->where(new Comparison('e.name', Operator::Equal, 'foo')));
    }

    public function testAddCriteriaRecordsComparisonWithMappedOperator(): void
    {
        $query = new GenericDataQuery();

        $query->addCriteria('age', '>', 18);

        $expressions = $query->getExpressions();
        self::assertCount(1, $expressions);
        self::assertInstanceOf(Comparison::class, $expressions[0]);
        self::assertSame('age', $expressions[0]->field);
        self::assertSame(Operator::GreaterThan, $expressions[0]->operator);
        self::assertSame(18, $expressions[0]->value);
    }

    public function testAddCriteriaWithUnmappedOperatorIsSkipped(): void
    {
        $query = new GenericDataQuery();

        $query->addCriteria('name', 'LIKE', '%foo%');

        self::assertSame([], $query->getExpressions());
    }

    public function testAddSortNormalizesDirectionToUppercase(): void
    {
        $query = new GenericDataQuery();

        $query->addSort('e.name', 'desc');

        self::assertSame([['field' => 'e.name', 'direction' => 'DESC']], $query->getSorts());
    }

    public function testAddSortDefaultsToAscForAnyNonDescValue(): void
    {
        $query = new GenericDataQuery();

        $query->addSort('e.name', 'asc');

        self::assertSame([['field' => 'e.name', 'direction' => 'ASC']], $query->getSorts());
    }

    public function testAddSortAccumulatesMultipleSorts(): void
    {
        $query = new GenericDataQuery();

        $query->addSort('e.lastName', 'ASC');
        $query->addSort('e.firstName', 'DESC');

        self::assertSame(
            [
                ['field' => 'e.lastName', 'direction' => 'ASC'],
                ['field' => 'e.firstName', 'direction' => 'DESC'],
            ],
            $query->getSorts(),
        );
    }

    public function testSetPageSetsPageAndItemsPerPage(): void
    {
        $query = new GenericDataQuery();

        $query->setPage(2, 10);

        self::assertSame(2, $query->getPage());
        self::assertSame(10, $query->getItemsPerPage());
    }

    public function testDefaultPageAndItemsPerPage(): void
    {
        $query = new GenericDataQuery();

        self::assertSame(1, $query->getPage());
        self::assertSame(25, $query->getItemsPerPage());
    }

    public function testSetPageThrowsWhenPageIsLessThanOne(): void
    {
        $query = new GenericDataQuery();

        $this->expectException(\InvalidArgumentException::class);

        $query->setPage(0, 10);
    }

    public function testSetPageThrowsWhenItemsPerPageIsLessThanOne(): void
    {
        $query = new GenericDataQuery();

        $this->expectException(\InvalidArgumentException::class);

        $query->setPage(1, 0);
    }
}
