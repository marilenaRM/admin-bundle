<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;

final class DateRangeFilterTest extends TestCase
{
    public function testApplyBothDates(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.createdAt BETWEEN :filter_createdAt_from AND :filter_createdAt_to')
            ->willReturnSelf();

        $calls = [];
        $qb->method('setParameter')
            ->willReturnCallback(function (string $name, mixed $value) use ($qb, &$calls): QueryBuilder {
                $calls[] = [$name, $value];

                return $qb;
            });

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '2024-01-01', 'to' => '2024-12-31']);

        self::assertCount(2, $calls);
        self::assertSame('filter_createdAt_from', $calls[0][0]);
        self::assertEquals(new \DateTimeImmutable('2024-01-01'), $calls[0][1]);
        self::assertSame('filter_createdAt_to', $calls[1][0]);
        self::assertEquals(new \DateTimeImmutable('2024-12-31 23:59:59'), $calls[1][1]);
    }

    public function testApplyFromOnly(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.createdAt >= :filter_createdAt_from')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_createdAt_from', new \DateTimeImmutable('2024-06-01'))
            ->willReturnSelf();

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '2024-06-01', 'to' => '']);
    }

    public function testApplyToOnly(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.createdAt <= :filter_createdAt_to')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_createdAt_to', new \DateTimeImmutable('2024-12-31 23:59:59'))
            ->willReturnSelf();

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '', 'to' => '2024-12-31']);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('a.publishedAt BETWEEN :filter_publishedAt_from AND :filter_publishedAt_to')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        DateRangeFilter::make('publishedAt')->setAlias('a')->apply(new DoctrineDataQuery($qb), ['from' => '2024-01-01', 'to' => '2024-12-31']);
    }

    public function testApplyWithNonArrayDoesNothing(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('andWhere');
        $qb->expects(self::never())->method('setParameter');

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), 'not-an-array');
    }

    public function testApplyWithBothEmptyDoesNothing(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('andWhere');

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '', 'to' => '']);
    }

    public function testApplyInvertedBoundsSwapped(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.createdAt BETWEEN :filter_createdAt_from AND :filter_createdAt_to')
            ->willReturnSelf();

        $calls = [];
        $qb->method('setParameter')
            ->willReturnCallback(function (string $name, mixed $value) use ($qb, &$calls): QueryBuilder {
                $calls[] = [$name, $value];

                return $qb;
            });

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '2026-06-01', 'to' => '2026-01-01']);

        self::assertCount(2, $calls);
        self::assertSame('filter_createdAt_from', $calls[0][0]);
        self::assertEquals(new \DateTimeImmutable('2026-01-01'), $calls[0][1]);
        self::assertSame('filter_createdAt_to', $calls[1][0]);
        self::assertEquals(new \DateTimeImmutable('2026-06-01 23:59:59'), $calls[1][1]);
    }

    public function testApplyToOnlyDateHasEndOfDay(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.createdAt <= :filter_createdAt_to')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_createdAt_to', new \DateTimeImmutable('2026-01-01 23:59:59'))
            ->willReturnSelf();

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '', 'to' => '2026-01-01']);
    }

    public function testApplyToWithTimestampUnchanged(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.createdAt <= :filter_createdAt_to')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_createdAt_to', new \DateTimeImmutable('2026-01-01T12:00:00'))
            ->willReturnSelf();

        DateRangeFilter::make('createdAt')->apply(new DoctrineDataQuery($qb), ['from' => '', 'to' => '2026-01-01T12:00:00']);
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
