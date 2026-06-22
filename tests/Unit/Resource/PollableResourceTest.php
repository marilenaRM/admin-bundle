<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use PHPUnit\Framework\TestCase;

final class PollableResourceTest extends TestCase
{
    private function bareResource(): AbstractResource
    {
        return new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make([]); }
            public function configureActions(): ActionCollection { return ActionCollection::make([]); }
        };
    }

    public function testGetPollIntervalDefaultsToNull(): void
    {
        $resource = $this->bareResource();
        self::assertNull($resource->getPollInterval());
    }

    public function testPollSetsPollInterval(): void
    {
        $resource = $this->bareResource();
        $resource->poll(10_000);
        self::assertSame(10_000, $resource->getPollInterval());
    }

    public function testPollReturnsSelf(): void
    {
        $resource = $this->bareResource();
        self::assertSame($resource, $resource->poll(5_000));
    }

    public function testPollMinimumBoundaryAccepted(): void
    {
        $resource = $this->bareResource();
        $resource->poll(5_000);
        self::assertSame(5_000, $resource->getPollInterval());
    }

    public function testPollThrowsWhenIntervalTooShort(): void
    {
        $resource = $this->bareResource();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Poll interval must be at least 5000ms.');
        $resource->poll(4_999);
    }

    public function testPollThrowsForZeroInterval(): void
    {
        $resource = $this->bareResource();
        $this->expectException(\InvalidArgumentException::class);
        $resource->poll(0);
    }
}
