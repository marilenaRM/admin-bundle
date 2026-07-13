<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class EntityFilterTest extends TestCase
{
    public function testApplyProducesAssociationComparison(): void
    {
        $query = new InMemoryDataQuery();
        EntityFilter::make('category')->apply($query, 3);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.category', $comparison->field);
        self::assertSame(Operator::Equal, $comparison->operator);
        self::assertSame(3, $comparison->value);
        self::assertTrue($comparison->association);
    }

    public function testApplyPassesValueAsIs(): void
    {
        $query = new InMemoryDataQuery();
        EntityFilter::make('category')->apply($query, '5');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('5', $comparison->value);
        self::assertTrue($comparison->association);
    }

    public function testApplyPassesUuidAsIs(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $query = new InMemoryDataQuery();
        EntityFilter::make('owner')->apply($query, $uuid);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.owner', $comparison->field);
        self::assertSame($uuid, $comparison->value);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        EntityFilter::make('author')->setAlias('p')->apply($query, 1);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('p.author', $comparison->field);
        self::assertTrue($comparison->association);
    }

    public function testGetChoiceLabelDefaultsToToString(): void
    {
        self::assertSame('__toString', EntityFilter::make('category')->getChoiceLabel());
    }

    public function testSetChoiceLabel(): void
    {
        $filter = EntityFilter::make('category')->setChoiceLabel('name');

        self::assertSame('name', $filter->getChoiceLabel());
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'         => [null, true],
            'empty string' => ['', true],
            'integer zero' => [0, true],
            'string zero'  => ['0', true],
            'string id'    => ['3', false],
            'integer id'   => [7, false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, EntityFilter::make('category')->isEmpty($value));
    }

    public function testGetMaxResultsDefaultsTo100(): void
    {
        self::assertSame(100, EntityFilter::make('category')->getMaxResults());
    }

    public function testSetMaxResultsChangesValue(): void
    {
        $filter = EntityFilter::make('category')->setMaxResults(50);

        self::assertSame(50, $filter->getMaxResults());
    }

    public function testSetMaxResultsReturnsSameInstance(): void
    {
        $filter = EntityFilter::make('category');
        $returned = $filter->setMaxResults(25);

        self::assertSame($filter, $returned);
    }

    public function testSetMaxResultsThrowsOnZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EntityFilter::make('category')->setMaxResults(0);
    }

    public function testSetMaxResultsThrowsOnNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EntityFilter::make('category')->setMaxResults(-1);
    }
}
