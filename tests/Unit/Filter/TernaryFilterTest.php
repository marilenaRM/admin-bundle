<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\TernaryFilter;

final class TernaryFilterTest extends TestCase
{
    public function testDefaultTrueLabel(): void
    {
        self::assertSame('filter.yes', TernaryFilter::make('featured')->getTrueLabel());
    }

    public function testDefaultFalseLabel(): void
    {
        self::assertSame('filter.no', TernaryFilter::make('featured')->getFalseLabel());
    }

    public function testDefaultNullLabel(): void
    {
        self::assertSame('filter.any', TernaryFilter::make('featured')->getNullLabel());
    }

    public function testGetType(): void
    {
        self::assertSame('ternary', TernaryFilter::make('featured')->getType());
    }

    public function testWithTrueLabel(): void
    {
        $original = TernaryFilter::make('featured');
        $clone = $original->withTrueLabel('Published');

        self::assertNotSame($original, $clone);
        self::assertSame('Published', $clone->getTrueLabel());
        self::assertSame('filter.yes', $original->getTrueLabel());
    }

    public function testWithFalseLabel(): void
    {
        $original = TernaryFilter::make('featured');
        $clone = $original->withFalseLabel('Draft');

        self::assertNotSame($original, $clone);
        self::assertSame('Draft', $clone->getFalseLabel());
        self::assertSame('filter.no', $original->getFalseLabel());
    }

    public function testWithNullLabel(): void
    {
        $original = TernaryFilter::make('featured');
        $clone = $original->withNullLabel('All articles');

        self::assertNotSame($original, $clone);
        self::assertSame('All articles', $clone->getNullLabel());
        self::assertSame('filter.any', $original->getNullLabel());
    }

    public function testApplyWithTruthyStringValue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.featured = :filter_featured')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', true)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), '1');
    }

    public function testApplyWithFalsyStringValue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.featured = :filter_featured')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', false)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), '0');
    }

    public function testApplyWithBoolTrue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.featured = :filter_featured')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', true)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), true);
    }

    public function testApplyWithBoolFalse(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.featured = :filter_featured')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', false)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), false);
    }

    public function testApplyWithStringFalseIsInterpretedAsFalsy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.featured = :filter_featured')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', false)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), 'false');
    }

    public function testApplyWithStringTrueIsTruthy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', true)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), 'true');
    }

    public function testApplyWithStringOnIsTruthy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', true)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), 'on');
    }

    public function testApplyWithStringOffIsFalsy(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_featured', false)
            ->willReturnSelf();

        TernaryFilter::make('featured')->apply(new DoctrineDataQuery($qb), 'off');
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('p.published = :filter_published')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        TernaryFilter::make('published')->withAlias('p')->apply(new DoctrineDataQuery($qb), '1');
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'         => [null, true],
            'empty string' => ['', true],
            'string one'   => ['1', false],
            'string zero'  => ['0', false],
            'bool true'    => [true, false],
            'bool false'   => [false, false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, TernaryFilter::make('featured')->isEmpty($value));
    }
}
