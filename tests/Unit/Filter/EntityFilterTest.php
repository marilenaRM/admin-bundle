<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;

final class EntityFilterTest extends TestCase
{
    public function testApplyAddsIdentityCondition(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) = :filter_category')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_category', 3)
            ->willReturnSelf();

        EntityFilter::make('category')->apply(new DoctrineDataQuery($qb), 3);
    }

    public function testApplyPassesValueAsIs(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) = :filter_category')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_category', '5')
            ->willReturnSelf();

        EntityFilter::make('category')->apply(new DoctrineDataQuery($qb), '5');
    }

    public function testApplyPassesUuidAsIs(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.owner) = :filter_owner')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_owner', $uuid)
            ->willReturnSelf();

        EntityFilter::make('owner')->apply(new DoctrineDataQuery($qb), $uuid);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(p.author) = :filter_author')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        EntityFilter::make('author')->setAlias('p')->apply(new DoctrineDataQuery($qb), 1);
    }

    public function testGetChoiceLabelDefaultsToToString(): void
    {
        self::assertSame('__toString', EntityFilter::make('category')->getChoiceLabel());
    }

    public function testSetChoiceLabel(): void
    {
        $filter = EntityFilter::make('category')->setChoiceLabel('name');

        self::assertSame('name', $filter->getChoiceLabel());
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'         => [null, true],
            'empty string' => ['', true],
            'integer zero' => [0, true],
            'string zero'  => ['0', true],
            'string id'    => ['3', false],
            'integer id'   => [7, false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, EntityFilter::make('category')->isEmpty($value));
    }

    public function testGetMaxResultsDefaultsTo100(): void
    {
        self::assertSame(100, EntityFilter::make('category')->getMaxResults());
    }

    public function testSetMaxResultsChangesValue(): void
    {
        $filter = EntityFilter::make('category')->setMaxResults(50);

        self::assertSame(50, $filter->getMaxResults());
    }

    public function testSetMaxResultsReturnsSameInstance(): void
    {
        $filter = EntityFilter::make('category');
        $returned = $filter->setMaxResults(25);

        self::assertSame($filter, $returned);
    }

    public function testSetMaxResultsThrowsOnZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EntityFilter::make('category')->setMaxResults(0);
    }

    public function testSetMaxResultsThrowsOnNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EntityFilter::make('category')->setMaxResults(-1);
    }
}
