<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class DateRangeFilterTest extends TestCase
{
    public function testApplyBothDates(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '2024-01-01', 'to' => '2024-12-31']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.createdAt', $comparison->field);
        self::assertSame(Operator::Between, $comparison->operator);
        self::assertIsArray($comparison->value);
        self::assertEquals(new \DateTimeImmutable('2024-01-01'), $comparison->value[0]);
        self::assertEquals(new \DateTimeImmutable('2024-12-31 23:59:59'), $comparison->value[1]);
    }

    public function testApplyFromOnly(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '2024-06-01', 'to' => '']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.createdAt', $comparison->field);
        self::assertSame(Operator::GreaterThanOrEqual, $comparison->operator);
        self::assertEquals(new \DateTimeImmutable('2024-06-01'), $comparison->value);
    }

    public function testApplyToOnly(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '', 'to' => '2024-12-31']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::LessThanOrEqual, $comparison->operator);
        self::assertEquals(new \DateTimeImmutable('2024-12-31 23:59:59'), $comparison->value);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('publishedAt')->setAlias('a')->apply($query, ['from' => '2024-01-01', 'to' => '2024-12-31']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('a.publishedAt', $comparison->field);
        self::assertSame(Operator::Between, $comparison->operator);
    }

    public function testApplyWithNonArrayDoesNothing(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, 'not-an-array');

        self::assertSame([], $query->getExpressions());
    }

    public function testApplyWithBothEmptyDoesNothing(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '', 'to' => '']);

        self::assertSame([], $query->getExpressions());
    }

    public function testApplyInvertedBoundsSwapped(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '2026-06-01', 'to' => '2026-01-01']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::Between, $comparison->operator);
        self::assertEquals(new \DateTimeImmutable('2026-01-01'), $comparison->value[0]);
        self::assertEquals(new \DateTimeImmutable('2026-06-01 23:59:59'), $comparison->value[1]);
    }

    public function testApplyToOnlyDateHasEndOfDay(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '', 'to' => '2026-01-01']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::LessThanOrEqual, $comparison->operator);
        self::assertEquals(new \DateTimeImmutable('2026-01-01 23:59:59'), $comparison->value);
    }

    public function testApplyToWithTimestampUnchanged(): void
    {
        $query = new InMemoryDataQuery();
        DateRangeFilter::make('createdAt')->apply($query, ['from' => '', 'to' => '2026-01-01T12:00:00']);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame(Operator::LessThanOrEqual, $comparison->operator);
        self::assertEquals(new \DateTimeImmutable('2026-01-01T12:00:00'), $comparison->value);
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'             => [null, true],
            'empty string'     => ['', true],
            'empty array'      => [[], true],
            'both empty'       => [['from' => '', 'to' => ''], true],
            'both null'        => [['from' => null, 'to' => null], true],
            'from only'        => [['from' => '2024-01-01', 'to' => ''], false],
            'to only'          => [['from' => '', 'to' => '2024-12-31'], false],
            'both filled'      => [['from' => '2024-01-01', 'to' => '2024-12-31'], false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, DateRangeFilter::make('createdAt')->isEmpty($value));
    }
}
