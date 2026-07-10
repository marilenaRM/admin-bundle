<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataQuery;

final class BooleanFilterTest extends TestCase
{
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
            'int one'      => [1, true],
            'int zero'     => [0, false],
        ];
    }

    #[DataProvider('booleanValueProvider')]
    public function testApplyProducesEqualComparisonWithNativeBool(mixed $value, bool $expected): void
    {
        $query = new InMemoryDataQuery();
        BooleanFilter::make('isActive')->apply($query, $value);

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('e.isActive', $comparison->field);
        self::assertSame(Operator::Equal, $comparison->operator);
        self::assertSame($expected, $comparison->value);
        self::assertFalse($comparison->association);
    }

    public function testApplyUsesCustomAlias(): void
    {
        $query = new InMemoryDataQuery();
        BooleanFilter::make('published')->setAlias('p')->apply($query, '1');

        $comparison = $query->getExpressions()[0];
        self::assertInstanceOf(Comparison::class, $comparison);
        self::assertSame('p.published', $comparison->field);
        self::assertTrue($comparison->value);
    }

    public function testGetTypeIsBoolean(): void
    {
        self::assertSame('boolean', BooleanFilter::make('isActive')->getType());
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
