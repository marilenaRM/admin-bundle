<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class NumberRangeFilterTest extends TestCase
{
    public function testApplyBothBounds(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, ['min' => '10', 'max' => '200']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.price', $comparison->field);
        self::assertSame(Operator::Between, $comparison->operator);
        self::assertSame(['10', '200'], $comparison->value);
        self::assertSame(ValueType::Decimal, $comparison->valueType);
    }

    public function testApplyInvertedBoundsSwapped(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, ['min' => '500', 'max' => '10']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::Between, $comparison->operator);
        self::assertSame(['10', '500'], $comparison->value);
    }

    public function testApplyClampsConfiguredBounds(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')
            ->withMin(0)
            ->withMax(100)
            ->apply($query, ['min' => '-10', 'max' => '120']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(['0', '100'], $comparison->value);
        self::assertSame(ValueType::Decimal, $comparison->valueType);
    }

    public function testConfiguredBoundsAreExposed(): void
    {
        $filter = NumberRangeFilter::make('price')->withMin(0)->withMax(100);

        self::assertSame(0.0, $filter->getMin());
        self::assertSame(100.0, $filter->getMax());
    }

    public function testApplyMinOnly(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, ['min' => '50', 'max' => '']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::GreaterThanOrEqual, $comparison->operator);
        self::assertSame('50', $comparison->value);
        self::assertSame(ValueType::Decimal, $comparison->valueType);
    }

    public function testApplyMaxOnly(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, ['min' => '', 'max' => '100']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::LessThanOrEqual, $comparison->operator);
        self::assertSame('100', $comparison->value);
        self::assertSame(ValueType::Decimal, $comparison->valueType);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('amount')->setAlias('p')->apply($query, ['min' => '1', 'max' => '9']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('p.amount', $comparison->field);
        self::assertSame(Operator::Between, $comparison->operator);
    }

    public function testApplyWithNonArrayDoesNothing(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, 'not-an-array');

        self::assertSame([], $query->getExpressions());
    }

    public function testApplyWithBothEmptyDoesNothing(): void
    {
        $query = new InMemoryDataQuery();
        NumberRangeFilter::make('price')->apply($query, ['min' => '', 'max' => '']);

        self::assertSame([], $query->getExpressions());
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'         => [null, true],
            'empty string' => ['', true],
            'empty array'  => [[], true],
            'both empty'   => [['min' => '', 'max' => ''], true],
            'both null'    => [['min' => null, 'max' => null], true],
            'min only'     => [['min' => '10', 'max' => ''], false],
            'max only'     => [['min' => '', 'max' => '100'], false],
            'both filled'  => [['min' => '10', 'max' => '100'], false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, NumberRangeFilter::make('price')->isEmpty($value));
    }

    public function testExtractFromFilters(): void
    {
        $filter = NumberRangeFilter::make('price');
        $result = $filter->extractFromFilters(['price_min' => '10', 'price_max' => '200']);

        self::assertSame(['min' => '10', 'max' => '200'], $result);
    }

    public function testExtractFromFiltersWithMissingKeys(): void
    {
        $filter = NumberRangeFilter::make('price');
        $result = $filter->extractFromFilters([]);

        self::assertSame(['min' => null, 'max' => null], $result);
    }
}
