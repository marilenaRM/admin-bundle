<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;

final class SelectFilterTest extends TestCase
{
    public function testApplySingleValue(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.status = :filter_status')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_status', 'draft')
            ->willReturnSelf();

        SelectFilter::new('status')->apply($qb, 'draft');
    }

    public function testApplyMultipleValues(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e.status IN (:filter_status)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_status', ['draft', 'published'])
            ->willReturnSelf();

        SelectFilter::new('status')->multiple()->apply($qb, ['draft', 'published']);
    }

    public function testApplyMultipleFiltersEmptyValues(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('andWhere');

        SelectFilter::new('status')->multiple()->apply($qb, ['', null]);
    }

    public function testApplyAsRelationSingle(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) = :filter_category')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_category', '1')
            ->willReturnSelf();

        SelectFilter::new('category')->asRelation()->apply($qb, '1');
    }

    public function testApplyAsRelationMultiple(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) IN (:filter_category)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_category', ['1', '2'])
            ->willReturnSelf();

        SelectFilter::new('category')->multiple()->asRelation()->apply($qb, ['1', '2']);
    }

    public function testApplyUsesFieldOverride(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) IN (:filter_cat_filter)')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        SelectFilter::new('cat_filter')
            ->withField('category')
            ->multiple()
            ->asRelation()
            ->apply($qb, ['1', '2']);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('a.status = :filter_status')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        SelectFilter::new('status')->setAlias('a')->apply($qb, 'published');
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
        self::assertSame($expected, SelectFilter::new('status')->isEmpty($value));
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
        self::assertSame($expected, SelectFilter::new('status')->multiple()->isEmpty($value));
    }

    public function testGetTypeIsSelect(): void
    {
        self::assertSame('select', SelectFilter::new('status')->getType());
    }

    public function testIsMultiple(): void
    {
        $filter = SelectFilter::new('status');
        self::assertFalse($filter->isMultiple());

        $filter->multiple();
        self::assertTrue($filter->isMultiple());
    }
}
