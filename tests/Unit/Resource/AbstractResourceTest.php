<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use PHPUnit\Framework\TestCase;

final class AbstractResourceTest extends TestCase
{
    private function resourceWithAttribute(AsAdminResource $attr): AbstractResource
    {
        return new class($attr) extends AbstractResource {
            public function __construct(private readonly AsAdminResource $overrideAttr) {}
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
            private function readAttribute(): ?AsAdminResource { return $this->overrideAttr; }
        };
    }

    private function bareResource(): AbstractResource
    {
        return new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
    }

    public function testGetLabelFallbackFromClassName(): void
    {
        $resource = $this->bareResource();
        self::assertStringEndsWith('s', $resource->getLabel());
    }

    public function testGetSlugFallbackFromEntityClass(): void
    {
        $resource = $this->bareResource();
        self::assertSame('stdclass', $resource->getSlug());
    }

    public function testGetIconDefaultWithoutAttribute(): void
    {
        $resource = $this->bareResource();
        self::assertSame('squares-2x2', $resource->getIcon());
    }

    public function testGetOrderDefaultWithoutAttribute(): void
    {
        $resource = $this->bareResource();
        self::assertSame(0, $resource->getOrder());
    }
}
