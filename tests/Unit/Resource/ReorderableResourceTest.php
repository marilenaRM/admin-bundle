<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use PHPUnit\Framework\TestCase;

final class ReorderableResourceTest extends TestCase
{
    private function bareResource(): AbstractResource
    {
        return new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make([]); }
            public function configureActions(): ActionCollection { return ActionCollection::make([]); }
        };
    }

    public function testIsReorderableDefaultsFalse(): void
    {
        $resource = $this->bareResource();
        self::assertFalse($resource->isReorderable());
    }

    public function testReorderableMakesItTrue(): void
    {
        $resource = $this->bareResource();
        $resource->reorderable();
        self::assertTrue($resource->isReorderable());
    }

    public function testGetReorderFieldDefaultsToPosition(): void
    {
        $resource = $this->bareResource();
        $resource->reorderable();
        self::assertSame('position', $resource->getReorderField());
    }

    public function testGetReorderFieldCustom(): void
    {
        $resource = $this->bareResource();
        $resource->reorderable('rank');
        self::assertSame('rank', $resource->getReorderField());
    }

    public function testReorderableReturnsSelf(): void
    {
        $resource = $this->bareResource();
        self::assertSame($resource, $resource->reorderable());
    }
}
