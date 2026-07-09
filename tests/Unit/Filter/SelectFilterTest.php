<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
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

        SelectFilter::make('status')->apply(new DoctrineDataQuery($qb), 'draft');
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

        SelectFilter::make('status')->multiple()->apply(new DoctrineDataQuery($qb), ['draft', 'published']);
    }

    public function testApplyMultipleFiltersEmptyValues(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::never())->method('andWhere');

        SelectFilter::make('status')->multiple()->apply(new DoctrineDataQuery($qb), ['', null]);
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

        SelectFilter::make('category')->asRelation()->apply(new DoctrineDataQuery($qb), '1');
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

        SelectFilter::make('category')->multiple()->asRelation()->apply(new DoctrineDataQuery($qb), ['1', '2']);
    }

    public function testApplyUsesFieldOverride(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('IDENTITY(e.category) IN (:filter_cat_filter)')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        SelectFilter::make('cat_filter')
            ->withField('category')
            ->multiple()
            ->asRelation()
            ->apply(new DoctrineDataQuery($qb), ['1', '2']);
    }

    public function testApplyCollectionRelationMultiple(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('innerJoin')
            ->with('e.tags', 'e_tags_filter')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('distinct')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e_tags_filter.id IN (:filter_tags)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_tags', ['1', '2'])
            ->willReturnSelf();

        SelectFilter::make('tags')
            ->multiple()
            ->asCollectionRelation()
            ->apply(new DoctrineDataQuery($qb), ['1', '2']);
    }

    public function testApplyCollectionRelationUsesFieldOverrideAndIdentifier(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('innerJoin')
            ->with('e.tags', 'e_tag_filter_filter')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('distinct')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('e_tag_filter_filter.uuid = :filter_tag_filter')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_tag_filter', 'tag-1')
            ->willReturnSelf();

        SelectFilter::make('tag_filter')
            ->withField('tags')
            ->asCollectionRelation('uuid')
            ->apply(new DoctrineDataQuery($qb), 'tag-1');
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('a.status = :filter_status')
            ->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();

        SelectFilter::make('status')->setAlias('a')->apply(new DoctrineDataQuery($qb), 'published');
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
