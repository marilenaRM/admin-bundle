<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\TableTab;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\TableTab\TableTab;

final class TableTabTest extends TestCase
{
    public function testMakeCreatesTabWithNameAndLabel(): void
    {
        $tab = TableTab::make('foo', 'Foo');
        $this->assertSame('foo', $tab->getName());
        $this->assertSame('Foo', $tab->getLabel());
    }

    public function testDefaultsAreCorrect(): void
    {
        $tab = TableTab::make('foo', 'Foo');
        $this->assertSame(0, $tab->getOrder());
        $this->assertFalse($tab->showBadge());
        $this->assertNull($tab->getQueryCallback());
    }

    public function testWithQueryReturnsNewInstance(): void
    {
        $tab = TableTab::make('foo', 'Foo');
        $new = $tab->withQuery(static fn () => null);
        $this->assertNotSame($tab, $new);
        $this->assertNull($tab->getQueryCallback());
        $this->assertNotNull($new->getQueryCallback());
    }

    public function testWithOrderReturnsNewInstance(): void
    {
        $tab = TableTab::make('foo', 'Foo');
        $new = $tab->withOrder(5);
        $this->assertNotSame($tab, $new);
        $this->assertSame(0, $tab->getOrder());
        $this->assertSame(5, $new->getOrder());
    }

    public function testWithBadgeReturnsNewInstance(): void
    {
        $tab = TableTab::make('foo', 'Foo');
        $new = $tab->withBadge();
        $this->assertNotSame($tab, $new);
        $this->assertFalse($tab->showBadge());
        $this->assertTrue($new->showBadge());
    }

    public function testWithQueryCallbackIsInvocable(): void
    {
        $cb = static fn () => null;
        $tab = TableTab::make('foo', 'Foo')->withQuery($cb);
        $this->assertTrue(is_callable($tab->getQueryCallback()));
    }

    public function testImmutabilityPreservesAllFields(): void
    {
        $tab = TableTab::make('foo', 'Bar')
            ->withOrder(3)
            ->withBadge()
            ->withQuery(static fn () => null);

        $this->assertSame(3, $tab->getOrder());
        $this->assertTrue($tab->showBadge());
        $this->assertNotNull($tab->getQueryCallback());
        $this->assertSame('foo', $tab->getName());
        $this->assertSame('Bar', $tab->getLabel());
    }
}
