<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;

final class NumberRangeFilterTest extends TestCase
{
    public function testApplyBothBounds(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.price BETWEEN :filter_price_min AND :filter_price_max')
            ->willReturnSelf();

        $calls = [];
        $qb->method('setParameter')
            ->willReturnCallback(function (string $name, mixed $value, mixed $type) use ($qb, &$calls): QueryBuilder {
                $calls[] = [$name, $value, $type];

                return $qb;
            });

        NumberRangeFilter::make('price')->apply(new DoctrineDataQuery($qb), ['min' => '10', 'max' => '200']);

        self::assertCount(2, $calls);
        self::assertSame('filter_price_min', $calls[0][0]);
        self::assertSame('10', $calls[0][1]);
        self::assertSame(Types::DECIMAL, $calls[0][2]);
        self::assertSame('filter_price_max', $calls[1][0]);
        self::assertSame('200', $calls[1][1]);
        self::assertSame(Types::DECIMAL, $calls[1][2]);
    }

    public function testApplyInvertedBoundsSwapped(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.price BETWEEN :filter_price_min AND :filter_price_max')
            ->willReturnSelf();

        $calls = [];
        $qb->method('setParameter')
            ->willReturnCallback(function (string $name, mixed $value, mixed $type) use ($qb, &$calls): QueryBuilder {
                $calls[] = [$name, $value];

                return $qb;
            });

        NumberRangeFilter::make('price')->apply(new DoctrineDataQuery($qb), ['min' => '500', 'max' => '10']);

        self::assertSame('filter_price_min', $calls[0][0]);
        self::assertSame('10', $calls[0][1]);
        self::assertSame('filter_price_max', $calls[1][0]);
        self::assertSame('500', $calls[1][1]);
    }

    public function testApplyClampsConfiguredBounds(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.price BETWEEN :filter_price_min AND :filter_price_max')
            ->willReturnSelf();

        $calls = [];
        $qb->method('setParameter')
            ->willReturnCallback(function (string $name, mixed $value, mixed $type) use ($qb, &$calls): QueryBuilder {
                $calls[] = [$name, $value, $type];

                return $qb;
            });

        NumberRangeFilter::make('price')
            ->withMin(0)
            ->withMax(100)
            ->apply(new DoctrineDataQuery($qb), ['min' => '-10', 'max' => '120']);

        self::assertSame('filter_price_min', $calls[0][0]);
        self::assertSame('0', $calls[0][1]);
        self::assertSame(Types::DECIMAL, $calls[0][2]);
        self::assertSame('filter_price_max', $calls[1][0]);
        self::assertSame('100', $calls[1][1]);
        self::assertSame(Types::DECIMAL, $calls[1][2]);
    }

    public function testConfiguredBoundsAreExposed(): void
    {
        $filter = NumberRangeFilter::make('price')->withMin(0)->withMax(100);

        self::assertSame(0.0, $filter->getMin());
        self::assertSame(100.0, $filter->getMax());
    }

    public function testApplyMinOnly(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.price >= :filter_price_min')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_price_min', '50', Types::DECIMAL)
            ->willReturnSelf();

        NumberRangeFilter::make('price')->apply(new DoctrineDataQuery($qb), ['min' => '50', 'max' => '']);
    }

    public function testApplyMaxOnly(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.price <= :filter_price_max')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_price_max', '100', Types::DECIMAL)
            ->willReturnSelf();

        NumberRangeFilter::make('price')->apply(new DoctrineDataQuery($qb), ['min' => '', 'max' => '100']);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('p.amount BETWEEN :filter_amount_min AND :filter_amount_max')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        NumberRangeFilter::make('amount')->setAlias('p')->apply(new DoctrineDataQuery($qb), ['min' => '1', 'max' => '9']);
    }

    public function testApplyWithNonArrayDoesNothing(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('andWhere');

        NumberRangeFilter::make('price')->apply(new DoctrineDataQuery($qb), 'not-an-array');
    }

    public function testApplyWithBothEmptyDoesNothing(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('andWhere');

        NumberRangeFilter::make('price')->apply(new DoctrineDataQuery($qb), ['min' => '', 'max' => '']);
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
