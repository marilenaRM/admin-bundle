<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class MercureResourceTest extends TestCase
{
    private function bareResource(): AbstractResource
    {
        return new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make([]); }
            public function configureActions(): ActionCollection { return ActionCollection::make([]); }
        };
    }

    public function testGetMercureTopicsDefaultsToEmptyArray(): void
    {
        $resource = $this->bareResource();
        self::assertSame([], $resource->getMercureTopics());
    }

    public function testPollThenMercureThrowsLogicException(): void
    {
        $resource = $this->bareResource();
        $resource->poll(10_000);
        $this->expectException(\LogicException::class);
        $resource->mercure('topic');
    }

    public function testMercureThenPollThrowsLogicException(): void
    {
        if (!class_exists(\Symfony\Component\Mercure\HubInterface::class)) {
            self::markTestSkipped('Hub not installed');
        }

        $resource = $this->bareResource();
        $resource->mercure('topic');
        $this->expectException(\LogicException::class);
        $resource->poll(10_000);
    }

    public function testMercureConfiguresTopics(): void
    {
        if (!class_exists(\Symfony\Component\Mercure\HubInterface::class)) {
            self::markTestSkipped('Hub not installed');
        }

        $resource = $this->bareResource();
        $resource->mercure('a', 'b');
        self::assertSame(['a', 'b'], $resource->getMercureTopics());
    }

    public function testMercureWithoutHubThrowsLogicException(): void
    {
        if (class_exists(\Symfony\Component\Mercure\HubInterface::class)) {
            self::markTestSkipped('Hub installed — skip absence test');
        }

        $resource = $this->bareResource();
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/mercure/i');
        $resource->mercure('topic');
    }
}
