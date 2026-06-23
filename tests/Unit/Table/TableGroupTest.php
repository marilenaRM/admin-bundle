<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Table;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Table\TableGroup;

final class TableGroupTest extends TestCase
{
    public function testMakeStoresField(): void
    {
        self::assertSame('createdAt', TableGroup::make('createdAt')->getField());
    }

    public function testDefaultLabelHumanizesFieldName(): void
    {
        $label = TableGroup::make('createdAt')->getLabel();
        self::assertNotEmpty($label);
        self::assertNotSame('', $label);
    }

    public function testWithLabelOverridesDefaultLabel(): void
    {
        $group = TableGroup::make('createdAt');
        $returned = $group->withLabel('Custom');
        self::assertSame('Custom', $group->getLabel());
        self::assertSame('Custom', $returned->getLabel());
    }

    public function testWithLabelReturnsSameInstance(): void
    {
        $group = TableGroup::make('createdAt');
        $returned = $group->withLabel('Custom');
        self::assertSame($group, $returned);
    }

    public function testWithLabelIsFluent(): void
    {
        $group = TableGroup::make('status')->withLabel('Order Status');
        self::assertInstanceOf(TableGroup::class, $group);
        self::assertSame('Order Status', $group->getLabel());
    }
}
