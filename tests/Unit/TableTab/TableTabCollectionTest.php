<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\TableTab;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\TableTab\TableTab;
use Sensiolabs\LumineAdminBundle\TableTab\TableTabCollection;

final class TableTabCollectionTest extends TestCase
{
    public function testMakeEmptyCollection(): void
    {
        $col = TableTabCollection::make();
        $this->assertTrue($col->isEmpty());
        $this->assertSame(0, $col->count());
    }

    public function testMakeWithTabs(): void
    {
        $col = TableTabCollection::make([
            TableTab::make('a', 'A'),
            TableTab::make('b', 'B'),
        ]);
        $this->assertSame(2, $col->count());
        $this->assertFalse($col->isEmpty());
    }

    public function testAdd(): void
    {
        $col = TableTabCollection::make();
        $tab = TableTab::make('foo', 'Foo');
        $col->add($tab);
        $this->assertTrue($col->has('foo'));
    }

    public function testGet(): void
    {
        $tab = TableTab::make('foo', 'Foo');
        $col = TableTabCollection::make([$tab]);
        $this->assertSame('foo', $col->get('foo')->getName());
    }

    public function testGetThrowsOnMissingTab(): void
    {
        $col = TableTabCollection::make();
        $this->expectException(\InvalidArgumentException::class);
        $col->get('nonexistent');
    }

    public function testAllReturnsSortedByOrder(): void
    {
        $col = TableTabCollection::make([
            TableTab::make('c', 'C')->withOrder(3),
            TableTab::make('a', 'A')->withOrder(1),
            TableTab::make('b', 'B')->withOrder(2),
        ]);
        $names = array_map(static fn (TableTab $t) => $t->getName(), $col->all());
        $this->assertSame(['a', 'b', 'c'], $names);
    }

    public function testGetIterator(): void
    {
        $col = TableTabCollection::make([
            TableTab::make('x', 'X'),
            TableTab::make('y', 'Y'),
        ]);
        $names = [];
        foreach ($col as $tab) {
            $names[] = $tab->getName();
        }
        $this->assertSame(['x', 'y'], $names);
    }

    public function testCount(): void
    {
        $col = TableTabCollection::make([
            TableTab::make('a', 'A'),
            TableTab::make('b', 'B'),
            TableTab::make('c', 'C'),
        ]);
        $this->assertSame(3, $col->count());
    }

    public function testHasReturnsFalseForMissingTab(): void
    {
        $col = TableTabCollection::make();
        $this->assertFalse($col->has('nope'));
    }
}
