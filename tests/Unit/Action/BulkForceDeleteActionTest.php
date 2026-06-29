<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\BulkForceDeleteAction;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class BulkForceDeleteActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = BulkForceDeleteAction::make();

        $this->assertSame('bulk_force_delete', $action->getName());
        $this->assertSame('bulk.force_delete_selection', $action->getLabel());
        $this->assertSame('trash', $action->getIcon());
        $this->assertNull($action->getRequiredRole());
    }

    public function testRequireRole(): void
    {
        $action = BulkForceDeleteAction::make()->requireRole('ROLE_SUPER_ADMIN');

        $this->assertSame('ROLE_SUPER_ADMIN', $action->getRequiredRole());
    }

    public function testExecuteRemovesEntities(): void
    {
        $entity1 = new \stdClass();
        $entity2 = new \stdClass();

        $removed = [];
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $dataProvider->method('findOne')
            ->willReturnMap([
                ['App\Entity\Article', '1', $entity1],
                ['App\Entity\Article', '2', $entity2],
            ]);
        $dataProvider->method('remove')
            ->willReturnCallback(function (object $e) use (&$removed): void {
                $removed[] = $e;
            });

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('getEntityClass')->willReturn('App\Entity\Article');
        $resource->method('isSoftDeletable')->willReturn(true);

        BulkForceDeleteAction::make()->execute(['1', '2'], $dataProvider, $resource);

        $this->assertSame([$entity1, $entity2], $removed);
    }

    public function testExecuteSkipsMissingEntities(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $dataProvider->expects($this->once())
            ->method('findOne')
            ->with('App\Entity\Article', '99999')
            ->willReturn(null);
        $dataProvider->expects($this->never())->method('remove');

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('getEntityClass')->willReturn('App\Entity\Article');
        $resource->method('isSoftDeletable')->willReturn(true);

        BulkForceDeleteAction::make()->execute(['99999'], $dataProvider, $resource);
    }

    public function testExecuteThrowsLogicExceptionForNonSoftDeletableResource(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('isSoftDeletable')->willReturn(false);

        $this->expectException(\LogicException::class);

        BulkForceDeleteAction::make()->execute(['1'], $dataProvider, $resource);
    }
}
