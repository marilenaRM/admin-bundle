<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use PHPUnit\Framework\TestCase;

final class ActionTest extends TestCase
{
    public function testCreateAction(): void
    {
        $action = CreateAction::make();

        self::assertSame('create', $action->getName());
        self::assertSame('action.new', $action->getLabel());
        self::assertSame('plus', $action->getIcon());
        self::assertNull($action->getRequiredRole());
    }

    public function testDeleteAction(): void
    {
        $action = DeleteAction::make();

        self::assertSame('delete', $action->getName());
        self::assertSame('action.delete', $action->getLabel());
        self::assertSame('trash', $action->getIcon());
    }

    public function testEditAction(): void
    {
        $action = EditAction::make();

        self::assertSame('edit', $action->getName());
        self::assertSame('action.edit', $action->getLabel());
        self::assertSame('pencil', $action->getIcon());
    }

    public function testShowAction(): void
    {
        $action = ShowAction::make();

        self::assertSame('show', $action->getName());
        self::assertSame('action.show', $action->getLabel());
        self::assertSame('eye', $action->getIcon());
    }

    public function testRequireRole(): void
    {
        $action = DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN');

        self::assertSame('ROLE_SUPER_ADMIN', $action->getRequiredRole());
    }

    public function testActionCollectionGetThrowsOnMissing(): void
    {
        $collection = ActionCollection::make([CreateAction::make()]);

        $this->expectException(\InvalidArgumentException::class);
        $collection->get('nonexistent');
    }
}
