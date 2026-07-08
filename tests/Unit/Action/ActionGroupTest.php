<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionGroup;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\RowAction;

final class ActionGroupTest extends TestCase
{
    public function testDefaults(): void
    {
        $group = ActionGroup::make('more');

        $this->assertSame('more', $group->getName());
        $this->assertSame('...', $group->getLabel());
        $this->assertSame('ellipsis-horizontal', $group->getIcon());
        $this->assertSame('gray', $group->getColor());
        $this->assertSame(0, $group->getOrder());
        $this->assertNull($group->getRequiredRole());
        $this->assertSame([], $group->getItems());
    }

    public function testFluentSetters(): void
    {
        $group = ActionGroup::make('actions')
            ->setLabel('My Group')
            ->setIcon('dots')
            ->setColor('red')
            ->setOrder(5)
            ->requireRole('ROLE_ADMIN');

        $this->assertSame('My Group', $group->getLabel());
        $this->assertSame('dots', $group->getIcon());
        $this->assertSame('red', $group->getColor());
        $this->assertSame(5, $group->getOrder());
        $this->assertSame('ROLE_ADMIN', $group->getRequiredRole());

        $base = ActionGroup::make('chain');
        $returned = $base->setLabel('X');
        $this->assertSame($base, $returned);
    }

    public function testAddRowAction(): void
    {
        $group = ActionGroup::make('more');
        $group->add(RowAction::make('dup')->setLabel('Dup')->setRoute('app_home', fn ($e) => []));

        $rowActions = $group->getRowActions();
        $this->assertCount(1, $rowActions);
        $this->assertSame('dup', $rowActions[0]->getName());
        $this->assertSame([], $group->getModalActions());
        $this->assertCount(1, $group->getItems());
    }

    public function testAddModalAction(): void
    {
        $group = ActionGroup::make('more');
        $group->add(ModalAction::make('hide')->setLabel('Hide'));

        $modalActions = $group->getModalActions();
        $this->assertCount(1, $modalActions);
        $this->assertSame('hide', $modalActions[0]->getName());
        $this->assertSame([], $group->getRowActions());
    }

    public function testMixedItemsKeepInsertionOrder(): void
    {
        $group = ActionGroup::make('more');
        $group->add(RowAction::make('r1'));
        $group->add(ModalAction::make('m1'));
        $group->add(RowAction::make('r2'));

        $items = $group->getItems();
        $this->assertCount(3, $items);
        $this->assertInstanceOf(RowAction::class, $items[0]);
        $this->assertSame('r1', $items[0]->getName());
        $this->assertInstanceOf(ModalAction::class, $items[1]);
        $this->assertSame('m1', $items[1]->getName());
        $this->assertInstanceOf(RowAction::class, $items[2]);
        $this->assertSame('r2', $items[2]->getName());

        $rowActions = $group->getRowActions();
        $this->assertCount(2, $rowActions);
        $this->assertSame('r1', $rowActions[0]->getName());
        $this->assertSame('r2', $rowActions[1]->getName());

        $modalActions = $group->getModalActions();
        $this->assertCount(1, $modalActions);
        $this->assertSame('m1', $modalActions[0]->getName());
    }

    public function testDefaultHasNoPrimaryAction(): void
    {
        $group = ActionGroup::make('x');

        $this->assertNull($group->getPrimaryAction());
        $this->assertFalse($group->hasPrimaryAction());
    }

    public function testWithPrimaryActionSetsGetter(): void
    {
        $rowAction = RowAction::make('view')->setRoute('app_home', fn ($e) => []);
        $group = ActionGroup::make('more')->withPrimaryAction($rowAction);

        $this->assertSame($rowAction, $group->getPrimaryAction());
        $this->assertTrue($group->hasPrimaryAction());
    }

    public function testWithPrimaryActionAutoAddsItIfNotAlreadyAdded(): void
    {
        $modalAction = ModalAction::make('cancel')->setLabel('Cancel');
        $group = ActionGroup::make('more');
        $group->withPrimaryAction($modalAction);

        $this->assertCount(1, $group->getItems());
        $this->assertSame([$modalAction], $group->getModalActions());
    }

    public function testWithPrimaryActionDoesNotDuplicateIfAlreadyAdded(): void
    {
        $rowAction = RowAction::make('view')->setRoute('app_home', fn ($e) => []);
        $group = ActionGroup::make('more');
        $group->add($rowAction);
        $group->withPrimaryAction($rowAction);

        $this->assertCount(1, $group->getItems());
    }

    public function testWithPrimaryActionReturnsStatic(): void
    {
        $group = ActionGroup::make('more');
        $returned = $group->withPrimaryAction(RowAction::make('view')->setRoute('app_home', fn ($e) => []));

        $this->assertSame($group, $returned);
    }
}
