<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\Filter\AbstractFilter;

final class AbstractFilterTest extends TestCase
{
    public function testGetName(): void
    {
        self::assertSame('myField', $this->stub('myField')->getName());
    }

    public function testGetLabelGeneratedFromCamelCase(): void
    {
        self::assertSame('My Field', $this->stub('myField')->getLabel());
        self::assertSame('Created At', $this->stub('createdAt')->getLabel());
    }

    public function testSetLabelOverridesGenerated(): void
    {
        self::assertSame('Mon filtre', $this->stub('myField')->setLabel('Mon filtre')->getLabel());
    }

    /** @return array<string, array{mixed, bool}> */
    public static function isEmptyProvider(): array
    {
        return [
            'null'                      => [null, true],
            'empty string'              => ['', true],
            'empty array'               => [[], true],
            'array of empty strings'    => [['', ''], true],
            'array of nulls'            => [[null, null], true],
            'array mixed null and empty'=> [[null, ''], true],
            'array with zero string'    => [['0'], false],
            'array with one value'      => [['active'], false],
            'array mixed empty and set' => [['active', ''], false],
            'string value'              => ['foo', false],
            'zero'                      => [0, false],
            'false'                     => [false, false],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(mixed $value, bool $expected): void
    {
        self::assertSame($expected, $this->stub('field')->isEmpty($value));
    }

    public function testWithFieldReturnsNewInstance(): void
    {
        $filter = $this->stub('field');
        self::assertNotSame($filter, $filter->withField('custom'));
    }

    public function testWithFieldDoesNotMutateOriginal(): void
    {
        $filter = $this->stub('myField');
        $clone = $filter->withField('custom');

        self::assertSame('myField', $filter->getField());
        self::assertSame('custom', $clone->getField());
    }

    public function testWithAliasReturnsNewInstance(): void
    {
        $filter = $this->stub('field');
        self::assertNotSame($filter, $filter->withAlias('x'));
    }

    public function testWithAliasDoesNotMutateOriginal(): void
    {
        $filter = $this->stub('field');
        $clone = $filter->withAlias('custom');

        self::assertSame('e', $filter->getAlias());
        self::assertSame('custom', $clone->getAlias());
    }

    private function stub(string $name): AbstractFilter
    {
        return new class ($name) extends AbstractFilter {
            public function apply(DataQueryInterface $query, mixed $value): void {}
        };
    }
}
