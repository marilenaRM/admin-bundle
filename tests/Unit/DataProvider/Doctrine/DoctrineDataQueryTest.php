<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider\Doctrine;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;

/**
 * Verifies the neutral-criteria → DQL translation. This is where the DQL-string
 * assertions previously living in the filter tests now reside.
 */
final class DoctrineDataQueryTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $whereClauses = [];

    /**
     * @var array<string, array{mixed, mixed}>
     */
    private array $parameters = [];

    /**
     * @var list<array{string, string}>
     */
    private array $joins = [];

    private int $distinctCalls = 0;

    private function createQueryBuilder(): QueryBuilder
    {
        // Shared collection so getParameters()->count() genuinely increments as
        // parameters are bound — this is what nextParameterName() relies on to
        // keep generated names unique across multiple criteria (incl. same field).
        $boundParameters = new ArrayCollection();
        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('getParameters')->willReturnCallback(static fn (): ArrayCollection => $boundParameters);
        $qb->method('andWhere')->willReturnCallback(function (string $clause) use ($qb): QueryBuilder {
            $this->whereClauses[] = $clause;

            return $qb;
        });
        $qb->method('setParameter')->willReturnCallback(function (string $name, mixed $value, mixed $type = null) use ($qb, $boundParameters): QueryBuilder {
            $this->parameters[$name] = [$value, $type];
            $boundParameters->set($name, $value);

            return $qb;
        });
        $qb->method('innerJoin')->willReturnCallback(function (string $join, string $alias) use ($qb): QueryBuilder {
            $this->joins[] = [$join, $alias];

            return $qb;
        });
        $qb->method('distinct')->willReturnCallback(function () use ($qb): QueryBuilder {
            ++$this->distinctCalls;

            return $qb;
        });

        return $qb;
    }

    /**
     * Extracts the single `:param` referenced in the (only) where clause.
     */
    private function soleParameterName(): string
    {
        self::assertCount(1, $this->whereClauses);
        preg_match('/:([A-Za-z0-9_]+)/', $this->whereClauses[0], $m);

        return $m[1] ?? '';
    }

    public function testEqualComparison(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $result = $query->where(new Comparison('e.name', Operator::Equal, 'foo'));

        self::assertSame($query, $result);
        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e.name = :%s', $param), $this->whereClauses[0]);
        self::assertSame(['foo', null], $this->parameters[$param]);
    }

    public function testNotEqualComparison(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.name', Operator::NotEqual, 'foo'));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e.name != :%s', $param), $this->whereClauses[0]);
    }

    public function testGreaterThanOrEqualComparison(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.price', Operator::GreaterThanOrEqual, '10'));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e.price >= :%s', $param), $this->whereClauses[0]);
    }

    public function testContainsEscapesWildcards(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.name', Operator::Contains, '100%_ready\\soon'));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('LOWER(e.name) LIKE LOWER(:%s)', $param), $this->whereClauses[0]);
        self::assertSame(['%100\\%\\_ready\\\\soon%', null], $this->parameters[$param]);
    }

    public function testNotContainsUsesNotLike(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.name', Operator::NotContains, 'foo'));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('LOWER(e.name) NOT LIKE LOWER(:%s)', $param), $this->whereClauses[0]);
        self::assertSame(['%foo%', null], $this->parameters[$param]);
    }

    public function testStartsWithPattern(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.name', Operator::StartsWith, '50%'));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('LOWER(e.name) LIKE LOWER(:%s)', $param), $this->whereClauses[0]);
        self::assertSame(['50\\%%', null], $this->parameters[$param]);
    }

    public function testEndsWithPattern(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.name', Operator::EndsWith, '_x'));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('LOWER(e.name) LIKE LOWER(:%s)', $param), $this->whereClauses[0]);
        self::assertSame(['%\\_x', null], $this->parameters[$param]);
    }

    public function testInComparison(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.status', Operator::In, ['a', 'b']));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e.status IN (:%s)', $param), $this->whereClauses[0]);
        self::assertSame([['a', 'b'], null], $this->parameters[$param]);
    }

    public function testNotInComparison(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.status', Operator::NotIn, ['a', 'b']));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e.status NOT IN (:%s)', $param), $this->whereClauses[0]);
    }

    public function testAssociationComparisonWrapsIdentity(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.category', Operator::Equal, 7, association: true));

        $param = $this->soleParameterName();
        self::assertSame(\sprintf('IDENTITY(e.category) = :%s', $param), $this->whereClauses[0]);
        self::assertSame([7, null], $this->parameters[$param]);
    }

    public function testBetweenDatesBindsTwoParameters(): void
    {
        $from = new \DateTimeImmutable('2024-01-01');
        $to = new \DateTimeImmutable('2024-12-31');
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.createdAt', Operator::Between, [$from, $to]));

        self::assertCount(1, $this->whereClauses);
        self::assertCount(2, $this->parameters);
        preg_match('/BETWEEN :([A-Za-z0-9_]+) AND :([A-Za-z0-9_]+)/', $this->whereClauses[0], $m);
        self::assertNotEmpty($m[1]);
        self::assertNotSame($m[1], $m[2]);
        self::assertSame([$from, null], $this->parameters[$m[1]]);
        self::assertSame([$to, null], $this->parameters[$m[2]]);
    }

    public function testBetweenDecimalBindsDecimalType(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.price', Operator::Between, ['10.50', '99.90'], valueType: ValueType::Decimal));

        preg_match('/BETWEEN :([A-Za-z0-9_]+) AND :([A-Za-z0-9_]+)/', $this->whereClauses[0], $m);
        self::assertSame(['10.50', Types::DECIMAL], $this->parameters[$m[1]]);
        self::assertSame(['99.90', Types::DECIMAL], $this->parameters[$m[2]]);
    }

    public function testDecimalComparisonBindsDecimalType(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.price', Operator::GreaterThanOrEqual, '10.50', valueType: ValueType::Decimal));

        $param = $this->soleParameterName();
        self::assertSame(['10.50', Types::DECIMAL], $this->parameters[$param]);
    }

    public function testIsNullEmitsNoParameter(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.deletedAt', Operator::IsNull));

        self::assertSame(['e.deletedAt IS NULL'], $this->whereClauses);
        self::assertSame([], $this->parameters);
    }

    public function testIsNotNullEmitsNoParameter(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new Comparison('e.deletedAt', Operator::IsNotNull));

        self::assertSame(['e.deletedAt IS NOT NULL'], $this->whereClauses);
        self::assertSame([], $this->parameters);
    }

    public function testCompositeAndJoinsFragmentsInSingleParenthesizedClause(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new CompositeExpression(Combinator::And, [
            new Comparison('e.name', Operator::Contains, 'foo'),
            new Comparison('e.price', Operator::GreaterThanOrEqual, '10', valueType: ValueType::Decimal),
        ]));

        self::assertCount(1, $this->whereClauses);
        $clause = $this->whereClauses[0];
        self::assertStringStartsWith('(', $clause);
        self::assertStringEndsWith(')', $clause);
        self::assertStringContainsString(' AND ', $clause);
        self::assertStringContainsString('LOWER(e.name) LIKE LOWER(:', $clause);
        self::assertStringContainsString('e.price >= :', $clause);
        self::assertCount(2, $this->parameters);
    }

    public function testCompositeOrUsesOrGlue(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new CompositeExpression(Combinator::Or, [
            new Comparison('e.inStock', Operator::Equal, false),
            new Comparison('e.deletedAt', Operator::IsNull),
        ]));

        self::assertCount(1, $this->whereClauses);
        self::assertStringContainsString(' OR ', $this->whereClauses[0]);
        self::assertStringContainsString('e.deletedAt IS NULL', $this->whereClauses[0]);
    }

    public function testCompositeWithSameFieldBindsDistinctParameters(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new CompositeExpression(Combinator::And, [
            new Comparison('e.name', Operator::Contains, 'foo'),
            new Comparison('e.name', Operator::NotContains, 'bar'),
        ]));

        // Two criteria on the SAME field must bind two DISTINCT parameters,
        // otherwise the second value would silently overwrite the first.
        self::assertCount(2, $this->parameters);
        self::assertCount(1, $this->whereClauses);
        preg_match_all('/:([A-Za-z0-9_]+)/', $this->whereClauses[0], $m);
        self::assertCount(2, $m[1]);
        self::assertNotSame($m[1][0], $m[1][1]);
        self::assertSame(['%foo%', null], $this->parameters[$m[1][0]]);
        self::assertSame(['%bar%', null], $this->parameters[$m[1][1]]);
    }

    public function testEmptyCompositeEmitsNothing(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new CompositeExpression(Combinator::And, []));

        self::assertSame([], $this->whereClauses);
        self::assertSame([], $this->parameters);
    }

    public function testCollectionComparisonInJoinsAndCallsDistinct(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new CollectionComparison('e.tags', 'id', Operator::In, ['1', '2']));

        self::assertSame([['e.tags', 'e_tags_filter']], $this->joins);
        self::assertSame(1, $this->distinctCalls);
        self::assertCount(1, $this->whereClauses);
        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e_tags_filter.id IN (:%s)', $param), $this->whereClauses[0]);
        self::assertSame([['1', '2'], null], $this->parameters[$param]);
    }

    public function testCollectionComparisonEqualSingleValue(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());
        $query->where(new CollectionComparison('e.tags', 'uuid', Operator::Equal, 'tag-1'));

        self::assertSame([['e.tags', 'e_tags_filter']], $this->joins);
        self::assertSame(1, $this->distinctCalls);
        $param = $this->soleParameterName();
        self::assertSame(\sprintf('e_tags_filter.uuid = :%s', $param), $this->whereClauses[0]);
    }

    public function testWhereReturnsSelf(): void
    {
        $query = new DoctrineDataQuery($this->createQueryBuilder());

        self::assertSame($query, $query->where(new Comparison('e.name', Operator::Equal, 'x')));
    }
}
