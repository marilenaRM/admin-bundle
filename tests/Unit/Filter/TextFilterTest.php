<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;

final class TextFilterTest extends TestCase
{
    public function testApplyAddsLikeCondition(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('LOWER(e.name) LIKE LOWER(:filter_name)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_name', '%foo%')
            ->willReturnSelf();

        TextFilter::new('name')->apply(new DoctrineDataQuery($qb), 'foo');
    }

    public function testApplyUsesCustomAlias(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('LOWER(p.title) LIKE LOWER(:filter_title)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_title', '%bar%')
            ->willReturnSelf();

        TextFilter::new('title')->setAlias('p')->apply(new DoctrineDataQuery($qb), 'bar');
    }

    public function testApplyWrapsValueWithWildcards(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('andWhere')->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_email', '%@example.com%')
            ->willReturnSelf();

        TextFilter::new('email')->apply(new DoctrineDataQuery($qb), '@example.com');
    }

    public function testApplyEscapesLikeWildcards(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('LOWER(e.name) LIKE LOWER(:filter_name)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_name', '%100\\%\\_ready\\\\soon%')
            ->willReturnSelf();

        TextFilter::new('name')->apply(new DoctrineDataQuery($qb), '100%_ready\\soon');
    }

    public function testApplyIsCaseInsensitive(): void
    {
        $qb = $this->createMock(QueryBuilder::class);
        $qb->expects(self::once())
            ->method('andWhere')
            ->with('LOWER(e.name) LIKE LOWER(:filter_name)')
            ->willReturnSelf();
        $qb->expects(self::once())
            ->method('setParameter')
            ->with('filter_name', '%FOO%')
            ->willReturnSelf();

        TextFilter::new('name')->apply(new DoctrineDataQuery($qb), 'FOO');
    }

    public function testIsEmptyReturnsTrueForEmptyString(): void
    {
        self::assertTrue(TextFilter::new('field')->isEmpty(''));
    }

    public function testIsEmptyReturnsFalseForNonEmptyString(): void
    {
        self::assertFalse(TextFilter::new('field')->isEmpty('x'));
    }
}
