<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class TextFilterTest extends TestCase
{
    public function testApplyProducesContainsComparison(): void
    {
        $query = new InMemoryDataQuery();
        TextFilter::make('name')->apply($query, 'foo');

        $expressions = $query->getExpressions();
        self::assertCount(1, $expressions);
        $comparison = $expressions[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.name', $comparison->field);
        self::assertSame(Operator::Contains, $comparison->operator);
        self::assertSame('foo', $comparison->value);
        self::assertFalse($comparison->association);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        TextFilter::make('title')->setAlias('p')->apply($query, 'bar');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('p.title', $comparison->field);
        self::assertSame('bar', $comparison->value);
    }

    public function testApplyPassesRawValueWithoutEscaping(): void
    {
        // Escaping now happens in the Doctrine translator, not in the filter.
        $query = new InMemoryDataQuery();
        TextFilter::make('name')->apply($query, '100%_ready\\soon');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('100%_ready\\soon', $comparison->value);
    }

    public function testApplyCastsValueToString(): void
    {
        $query = new InMemoryDataQuery();
        TextFilter::make('name')->apply($query, 42);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('42', $comparison->value);
    }

    public function testIsEmptyReturnsTrueForEmptyString(): void
    {
        self::assertTrue(TextFilter::make('field')->isEmpty(''));
    }

    public function testIsEmptyReturnsFalseForNonEmptyString(): void
    {
        self::assertFalse(TextFilter::make('field')->isEmpty('x'));
    }
}
