<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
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

        EntityFilter::new('category')->apply($qb, 3);
    }

    public function testApplyConvertsStringIdToInt(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) = :filter_category')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_category', 5)
            ->willReturnSelf();

        EntityFilter::new('category')->apply($qb, '5');
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(p.author) = :filter_author')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        EntityFilter::new('author')->setAlias('p')->apply($qb, 1);
    }

    public function testGetChoiceLabelDefaultsToToString(): void
    {
        self::assertSame('__toString', EntityFilter::new('category')->getChoiceLabel());
    }

    public function testSetChoiceLabel(): void
    {
        $filter = EntityFilter::new('category')->setChoiceLabel('name');

        self::assertSame('name', $filter->getChoiceLabel());
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'         => [null, true],
            'empty string' => ['', true],
            'integer zero' => [0, false],
            'string id'    => ['3', false],
            'integer id'   => [7, false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, EntityFilter::new('category')->isEmpty($value));
    }
}
