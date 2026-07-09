<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\QueryBuilderFilter;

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

    public function testApplyBuildsParameterizedAndExpressionForConfiguredRules(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $parameters = [];
        $qb->method('setParameter')->willReturnCallback(static function (string $name, mixed $value, mixed $type = null) use (&$parameters, $qb): QueryBuilder {
            $parameters[$name] = [$value, $type];

            return $qb;
        });
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('(LOWER(e.name) LIKE LOWER(:qb_d21f85ea_0) AND e.price >= :qb_d21f85ea_1 AND IDENTITY(e.category) = :qb_d21f85ea_2)')
            ->willReturnSelf();

        QueryBuilderFilter::make('advanced')
            ->addTextField('name')
            ->addNumberField('price')
            ->addRelationField('category')
            ->apply(new DoctrineDataQuery($qb), [
                'combinator' => 'and',
                'rules' => [
                    ['field' => 'name', 'operator' => 'contains', 'value' => '100%'],
                    ['field' => 'price', 'operator' => 'greater_than_or_equal', 'value' => '10.50'],
                    ['field' => 'category', 'operator' => 'equals', 'value' => '7'],
                ],
            ]);

        self::assertSame(['%100\%%', null], $parameters['qb_d21f85ea_0']);
        self::assertSame(['10.50', Types::DECIMAL], $parameters['qb_d21f85ea_1']);
        self::assertSame(['7', null], $parameters['qb_d21f85ea_2']);
    }

    public function testApplySupportsOrAndValueLessBooleanAndNullRules(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('setParameter');
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('(e.inStock = false OR e.deletedAt IS NULL)')
            ->willReturnSelf();

        QueryBuilderFilter::make('advanced')
            ->addBooleanField('inStock')
            ->addDateField('deletedAt')
            ->apply(new DoctrineDataQuery($qb), [
                'combinator' => 'or',
                'rules' => [
                    ['field' => 'inStock', 'operator' => 'is_false', 'value' => 'ignored'],
                    ['field' => 'deletedAt', 'operator' => 'is_null', 'value' => 'ignored'],
                ],
            ]);
    }

    public function testUnconfiguredFieldsInvalidOperatorsAndInvalidTypedValuesAreIgnored(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('setParameter');
        $qb->expects(self::never())->method('andWhere');

        QueryBuilderFilter::make('advanced')
            ->addTextField('name')
            ->addNumberField('price')
            ->addDateField('createdAt')
            ->apply(new DoctrineDataQuery($qb), [
                'combinator' => 'or) OR 1 = 1',
                'rules' => [
                    ['field' => 'name) = 1 OR (1', 'operator' => 'equals', 'value' => 'attack'],
                    ['field' => 'name', 'operator' => 'arbitrary_dql', 'value' => 'attack'],
                    ['field' => 'price', 'operator' => 'equals', 'value' => 'not-a-number'],
                    ['field' => 'createdAt', 'operator' => 'equals', 'value' => 'not-a-date'],
                ],
            ]);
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
