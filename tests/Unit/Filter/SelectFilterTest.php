<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class SelectFilterTest extends TestCase
{
    public function testApplySingleValue(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('status')->apply($query, 'draft');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.status', $comparison->field);
        self::assertSame(Operator::Equal, $comparison->operator);
        self::assertSame('draft', $comparison->value);
        self::assertFalse($comparison->association);
    }

    public function testApplyMultipleValues(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('status')->multiple()->apply($query, ['draft', 'published']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.status', $comparison->field);
        self::assertSame(Operator::In, $comparison->operator);
        self::assertSame(['draft', 'published'], $comparison->value);
    }

    public function testApplyMultipleFiltersEmptyValues(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('status')->multiple()->apply($query, ['', null]);

        self::assertSame([], $query->getExpressions());
    }

    public function testApplyAsRelationSingle(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('category')->asRelation()->apply($query, '1');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.category', $comparison->field);
        self::assertSame(Operator::Equal, $comparison->operator);
        self::assertSame('1', $comparison->value);
        self::assertTrue($comparison->association);
    }

    public function testApplyAsRelationMultiple(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('category')->multiple()->asRelation()->apply($query, ['1', '2']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.category', $comparison->field);
        self::assertSame(Operator::In, $comparison->operator);
        self::assertSame(['1', '2'], $comparison->value);
        self::assertTrue($comparison->association);
    }

    public function testApplyUsesFieldOverride(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('cat_filter')
            ->withField('category')
            ->multiple()
            ->asRelation()
            ->apply($query, ['1', '2']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.category', $comparison->field);
        self::assertTrue($comparison->association);
    }

    public function testApplyCollectionRelationMultiple(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('tags')
            ->multiple()
            ->asCollectionRelation()
            ->apply($query, ['1', '2']);

        $collection = $query->getExpressions()[0];
        self::assertInstanceOf(CollectionComparison::class, $collection);
        self::assertSame('e.tags', $collection->association);
        self::assertSame('id', $collection->property);
        self::assertSame(Operator::In, $collection->operator);
        self::assertSame(['1', '2'], $collection->value);
    }

    public function testApplyCollectionRelationUsesFieldOverrideAndIdentifier(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('tag_filter')
            ->withField('tags')
            ->asCollectionRelation('uuid')
            ->apply($query, 'tag-1');

        $collection = $query->getExpressions()[0];
        self::assertInstanceOf(CollectionComparison::class, $collection);
        self::assertSame('e.tags', $collection->association);
        self::assertSame('uuid', $collection->property);
        self::assertSame(Operator::Equal, $collection->operator);
        self::assertSame('tag-1', $collection->value);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        SelectFilter::make('status')->setAlias('a')->apply($query, 'published');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('a.status', $comparison->field);
        self::assertSame('published', $comparison->value);
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProviderSingle(): array
    {
        return [
            'null'         => [null, true],
            'empty string' => ['', true],
            'empty array'  => [[], true],
            'non-empty'    => ['draft', false],
        ];
    }

    #[DataProvider('isEmptyProviderSingle')]
    public function testIsEmptySingle(mixed $value, bool $expected): void
    {
        self::assertSame($expected, SelectFilter::make('status')->isEmpty($value));
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProviderMultiple(): array
    {
        return [
            'null'          => [null, true],
            'empty array'   => [[], true],
            'all empty str' => [['', ''], true],
            'mixed'         => [['draft', ''], false],
            'filled'        => [['draft', 'published'], false],
        ];
    }

    #[DataProvider('isEmptyProviderMultiple')]
    public function testIsEmptyMultiple(mixed $value, bool $expected): void
    {
        self::assertSame($expected, SelectFilter::make('status')->multiple()->isEmpty($value));
    }

    public function testGetTypeIsSelect(): void
    {
        self::assertSame('select', SelectFilter::make('status')->getType());
    }

    public function testIsMultiple(): void
    {
        $filter = SelectFilter::make('status');
        self::assertFalse($filter->isMultiple());

        $filter->multiple();
        self::assertTrue($filter->isMultiple());
    }
}
