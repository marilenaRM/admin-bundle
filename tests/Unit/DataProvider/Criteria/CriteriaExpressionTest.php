<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataProvider\Criteria;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;

final class CriteriaExpressionTest extends TestCase
{
    public function testOperatorHasExpectedCases(): void
    {
        $names = array_map(static fn (Operator $o): string => $o->name, Operator::cases());

        self::assertSame([
            'Equal', 'NotEqual', 'GreaterThan', 'GreaterThanOrEqual', 'LessThan', 'LessThanOrEqual',
            'Contains', 'NotContains', 'StartsWith', 'EndsWith', 'In', 'NotIn', 'Between', 'IsNull', 'IsNotNull',
        ], $names);
    }

    public function testCombinatorIsStringBacked(): void
    {
        self::assertSame('and', Combinator::And->value);
        self::assertSame('or', Combinator::Or->value);
    }

    public function testValueTypeHasOnlyAutoAndDecimal(): void
    {
        $names = array_map(static fn (ValueType $v): string => $v->name, ValueType::cases());

        self::assertSame(['Auto', 'Decimal'], $names);
    }

    public function testComparisonExposesReadonlyPropsAndDefaults(): void
    {
        $comparison = new Comparison('e.name', Operator::Equal, 'foo');

        self::assertInstanceOf(Expression::class, $comparison);
        self::assertSame('e.name', $comparison->field);
        self::assertSame(Operator::Equal, $comparison->operator);
        self::assertSame('foo', $comparison->value);
        self::assertFalse($comparison->association);
        self::assertSame(ValueType::Auto, $comparison->valueType);
    }

    public function testComparisonDefaultValueIsNull(): void
    {
        $comparison = new Comparison('e.deletedAt', Operator::IsNull);

        self::assertNull($comparison->value);
    }

    public function testComparisonAcceptsAssociationAndValueType(): void
    {
        $comparison = new Comparison('e.category', Operator::Equal, 3, association: true, valueType: ValueType::Decimal);

        self::assertTrue($comparison->association);
        self::assertSame(ValueType::Decimal, $comparison->valueType);
    }

    public function testCompositeExpressionExposesCombinatorAndChildren(): void
    {
        $child = new Comparison('e.name', Operator::Equal, 'x');
        $composite = new CompositeExpression(Combinator::Or, [$child]);

        self::assertInstanceOf(Expression::class, $composite);
        self::assertSame(Combinator::Or, $composite->combinator);
        self::assertSame([$child], $composite->expressions);
    }

    public function testCollectionComparisonExposesReadonlyProps(): void
    {
        $collection = new CollectionComparison('e.tags', 'id', Operator::In, ['1', '2']);

        self::assertInstanceOf(Expression::class, $collection);
        self::assertSame('e.tags', $collection->association);
        self::assertSame('id', $collection->property);
        self::assertSame(Operator::In, $collection->operator);
        self::assertSame(['1', '2'], $collection->value);
    }

    public function testCollectionComparisonDefaultValueIsNull(): void
    {
        $collection = new CollectionComparison('e.tags', 'id', Operator::Equal);

        self::assertNull($collection->value);
    }
}
