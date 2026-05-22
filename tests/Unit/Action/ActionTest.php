<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Tests\Unit\Action;

use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\CreateAction;
use Maruf\AdminBundle\Action\DeleteAction;
use Maruf\AdminBundle\Action\EditAction;
use Maruf\AdminBundle\Action\ShowAction;
use PHPUnit\Framework\TestCase;

final class ActionTest extends TestCase
{
    public function testCreateAction(): void
    {
        $action = CreateAction::make();

        self::assertSame('create', $action->getName());
        self::assertSame('New', $action->getLabel());
        self::assertSame('plus', $action->getIcon());
        self::assertNull($action->getRequiredRole());
    }

    public function testDeleteAction(): void
    {
        $action = DeleteAction::make();

        self::assertSame('delete', $action->getName());
        self::assertSame('Delete', $action->getLabel());
        self::assertSame('trash', $action->getIcon());
    }

    public function testEditAction(): void
    {
        $action = EditAction::make();

        self::assertSame('edit', $action->getName());
        self::assertSame('Edit', $action->getLabel());
        self::assertSame('pencil', $action->getIcon());
    }

    public function testShowAction(): void
    {
        $action = ShowAction::make();

        self::assertSame('show', $action->getName());
        self::assertSame('Voir', $action->getLabel());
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
