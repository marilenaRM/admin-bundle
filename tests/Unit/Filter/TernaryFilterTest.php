<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\Filter\TernaryFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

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

    /** @return array<string, array{mixed, bool}> */
    public static function booleanValueProvider(): array
    {
        return [
            'string one'   => ['1', true],
            'string zero'  => ['0', false],
            'bool true'    => [true, true],
            'bool false'   => [false, false],
            'string false' => ['false', false],
            'string true'  => ['true', true],
            'string on'    => ['on', true],
            'string off'   => ['off', false],
        ];
    }

    #[DataProvider('booleanValueProvider')]
    public function testApplyProducesEqualComparisonWithNativeBool(mixed $value, bool $expected): void
    {
        $query = new InMemoryDataQuery();
        TernaryFilter::make('featured')->apply($query, $value);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.featured', $comparison->field);
        self::assertSame(Operator::Equal, $comparison->operator);
        self::assertSame($expected, $comparison->value);
        self::assertFalse($comparison->association);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        TernaryFilter::make('published')->withAlias('p')->apply($query, '1');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('p.published', $comparison->field);
        self::assertTrue($comparison->value);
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
