<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;

final class BooleanFilterTest extends TestCase
{
    public function testApplyWithTruthyStringValue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.isActive = :filter_isActive')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', true)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), '1');
    }

    public function testApplyWithFalsyStringValue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.isActive = :filter_isActive')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', false)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), '0');
    }

    public function testApplyWithBoolTrue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.isActive = :filter_isActive')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', true)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), true);
    }

    public function testApplyWithBoolFalse(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.isActive = :filter_isActive')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', false)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), false);
    }

    public function testApplyWithStringFalseIsInterpretedAsFalsy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.isActive = :filter_isActive')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', false)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), 'false');
    }

    public function testApplyWithStringTrueIsTruthy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', true)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), 'true');
    }

    public function testApplyWithStringOnIsTruthy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', true)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), 'on');
    }

    public function testApplyWithStringOffIsFalsy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', false)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), 'off');
    }

    public function testApplyWithIntOneIsTruthy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', true)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), 1);
    }

    public function testApplyWithIntZeroIsFalsy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_isActive', false)
            ->willReturnSelf();

        BooleanFilter::make('isActive')->apply(new DoctrineDataQuery($qb), 0);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('p.published = :filter_published')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        BooleanFilter::make('published')->setAlias('p')->apply(new DoctrineDataQuery($qb), '1');
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'          => [null, true],
            'empty string'  => ['', true],
            'string one'    => ['1', false],
            'string zero'   => ['0', false],
            'bool true'     => [true, false],
            'bool false'    => [false, false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, BooleanFilter::make('isActive')->isEmpty($value));
    }
}
