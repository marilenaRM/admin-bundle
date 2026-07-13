<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;
use Sensiolabs\LumineAdminBundle\Filter\QueryBuilderFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class QueryBuilderFilterTest extends TestCase
{
    public function testConfiguredFieldsExposeOnlyTheirSupportedOperators(): void
    {
        $filter = QueryBuilderFilter::make('advanced')
            ->addTextField('name', 'Product name')
            ->addBooleanField('inStock')
            ->addNumberField('price')
            ->addDateField('createdAt')
            ->addRelationField('category', choiceLabel: 'name', maxResults: 25);

        self::assertSame('query_builder', $filter->getType());
        self::assertSame(['equals', 'not_equals', 'contains', 'not_contains', 'starts_with', 'ends_with', 'is_null', 'is_not_null'], $filter->getOperatorsFor('name'));
        self::assertSame(['is_true', 'is_false'], $filter->getOperatorsFor('inStock'));
        self::assertSame(['equals', 'not_equals', 'is_null', 'is_not_null'], $filter->getOperatorsFor('category'));
        self::assertSame([], $filter->getOperatorsFor('unknown'));
        self::assertSame('Product name', $filter->getFields()[0]['label']);
        self::assertSame(25, $filter->getFields()[4]['maxResults']);
    }

    public function testApplyBuildsCompositeAndExpressionForConfiguredRules(): void
    {
        $query = new InMemoryDataQuery();
        QueryBuilderFilter::make('advanced')
            ->addTextField('name')
            ->addNumberField('price')
            ->addRelationField('category')
            ->apply($query, [
                'combinator' => 'and',
                'rules' => [
                    ['field' => 'name', 'operator' => 'contains', 'value' => '100%'],
                    ['field' => 'price', 'operator' => 'greater_than_or_equal', 'value' => '10.50'],
                    ['field' => 'category', 'operator' => 'equals', 'value' => '7'],
                ],
            ]);

        $composite = $query->getExpressions()[0];
        self::assertInstanceOf(CompositeExpression::class, $composite);
        self::assertSame(Combinator::And, $composite->combinator);
        self::assertCount(3, $composite->expressions);

        [$name, $price, $category] = $composite->expressions;

        self::assertInstanceOf(Comparison::class, $name);
        self::assertSame('e.name', $name->field);
        self::assertSame(Operator::Contains, $name->operator);
        self::assertSame('100%', $name->value);
        self::assertFalse($name->association);

        self::assertInstanceOf(Comparison::class, $price);
        self::assertSame('e.price', $price->field);
        self::assertSame(Operator::GreaterThanOrEqual, $price->operator);
        self::assertSame('10.50', $price->value);
        self::assertSame(ValueType::Decimal, $price->valueType);

        self::assertInstanceOf(Comparison::class, $category);
        self::assertSame('e.category', $category->field);
        self::assertSame(Operator::Equal, $category->operator);
        self::assertSame('7', $category->value);
        self::assertTrue($category->association);
    }

    public function testApplySupportsOrAndValueLessBooleanAndNullRules(): void
    {
        $query = new InMemoryDataQuery();
        QueryBuilderFilter::make('advanced')
            ->addBooleanField('inStock')
            ->addDateField('deletedAt')
            ->apply($query, [
                'combinator' => 'or',
                'rules' => [
                    ['field' => 'inStock', 'operator' => 'is_false', 'value' => 'ignored'],
                    ['field' => 'deletedAt', 'operator' => 'is_null', 'value' => 'ignored'],
                ],
            ]);

        $composite = $query->getExpressions()[0];
        self::assertInstanceOf(CompositeExpression::class, $composite);
        self::assertSame(Combinator::Or, $composite->combinator);
        self::assertCount(2, $composite->expressions);

        [$inStock, $deletedAt] = $composite->expressions;

        self::assertInstanceOf(Comparison::class, $inStock);
        self::assertSame('e.inStock', $inStock->field);
        self::assertSame(Operator::Equal, $inStock->operator);
        self::assertFalse($inStock->value);

        self::assertInstanceOf(Comparison::class, $deletedAt);
        self::assertSame('e.deletedAt', $deletedAt->field);
        self::assertSame(Operator::IsNull, $deletedAt->operator);
        self::assertNull($deletedAt->value);
    }

    public function testUnconfiguredFieldsInvalidOperatorsAndInvalidTypedValuesAreIgnored(): void
    {
        $query = new InMemoryDataQuery();
        QueryBuilderFilter::make('advanced')
            ->addTextField('name')
            ->addNumberField('price')
            ->addDateField('createdAt')
            ->apply($query, [
                'combinator' => 'or) OR 1 = 1',
                'rules' => [
                    ['field' => 'name) = 1 OR (1', 'operator' => 'equals', 'value' => 'attack'],
                    ['field' => 'name', 'operator' => 'arbitrary_dql', 'value' => 'attack'],
                    ['field' => 'price', 'operator' => 'equals', 'value' => 'not-a-number'],
                    ['field' => 'createdAt', 'operator' => 'equals', 'value' => 'not-a-date'],
                ],
            ]);

        // No valid active rule → the filter produced no expression at all.
        self::assertSame([], $query->getExpressions());
    }

    public function testRejectsConfiguredDqlFragments(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('valid Doctrine identifier');

        QueryBuilderFilter::make('advanced')->addTextField('name) OR 1 = 1');
    }

    public function testEmptyStateRequiresAtLeastOneValidActiveRule(): void
    {
        $filter = QueryBuilderFilter::make('advanced')->addTextField('name')->addBooleanField('inStock');

        self::assertTrue($filter->isEmpty(null));
        self::assertTrue($filter->isEmpty(['rules' => []]));
        self::assertTrue($filter->isEmpty(['rules' => [['field' => 'name', 'operator' => 'contains', 'value' => '']]]));
        self::assertFalse($filter->isEmpty(['rules' => [['field' => 'inStock', 'operator' => 'is_true', 'value' => '']]]));
    }
}
