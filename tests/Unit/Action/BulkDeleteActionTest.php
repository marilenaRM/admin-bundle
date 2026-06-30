<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class BulkDeleteActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = BulkDeleteAction::make();

        $this->assertSame('bulk_delete', $action->getName());
        $this->assertSame('bulk.delete_selection', $action->getLabel());
        $this->assertSame('trash', $action->getIcon());
        $this->assertNull($action->getRequiredRole());
    }

    public function testRequireRole(): void
    {
        $action = BulkDeleteAction::make()->requireRole('ROLE_SUPER_ADMIN');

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
                ['App\Entity\Product', '1', $entity1],
                ['App\Entity\Product', '2', $entity2],
            ]);
        $dataProvider->method('remove')
            ->willReturnCallback(function (object $e) use (&$removed): void {
                $removed[] = $e;
            });

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('getEntityClass')->willReturn('App\Entity\Product');
        $resource->method('canDeleteRecord')->willReturn(true);
        $resource->method('isSoftDeletable')->willReturn(false);

        BulkDeleteAction::make()->execute(['1', '2'], $dataProvider, $resource);

        $this->assertSame([$entity1, $entity2], $removed);
    }

    public function testExecuteSkipsMissingEntities(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $dataProvider->expects($this->once())
            ->method('findOne')
            ->with('App\Entity\Product', '99999')
            ->willReturn(null);
        $dataProvider->expects($this->never())->method('remove');

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('getEntityClass')->willReturn('App\Entity\Product');
        $resource->method('canDeleteRecord')->willReturn(true);
        $resource->method('isSoftDeletable')->willReturn(false);

        BulkDeleteAction::make()->execute(['99999'], $dataProvider, $resource);
    }

    public function testExecuteDoesNotReevaluateRecordAuthorization(): void
    {
        $allowed = new \stdClass();
        $denied  = new \stdClass();

        $removed = [];
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $dataProvider->method('findOne')
            ->willReturnMap([
                ['App\Entity\Product', '1', $allowed],
                ['App\Entity\Product', '2', $denied],
            ]);
        $dataProvider->method('remove')
            ->willReturnCallback(function (object $e) use (&$removed): void {
                $removed[] = $e;
            });

        $resource = $this->createMock(AbstractResource::class);
        $resource->method('getEntityClass')->willReturn('App\Entity\Product');
        $resource->method('isSoftDeletable')->willReturn(false);

        BulkDeleteAction::make()->execute(['1', '2'], $dataProvider, $resource);

        $this->assertSame([$allowed, $denied], $removed);
    }
}
