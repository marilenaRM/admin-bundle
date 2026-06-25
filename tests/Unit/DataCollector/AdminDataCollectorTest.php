<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DataCollector;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataCollector\AdminDataCollector;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistryInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminDataCollectorTest extends TestCase
{
    private ResourceRegistryInterface&MockObject $registry;
    private AdminDataCollector $collector;

    protected function setUp(): void
    {
        $this->registry = $this->createMock(ResourceRegistryInterface::class);
        $this->collector = new AdminDataCollector($this->registry);
    }

    public function testGetNameReturnsLumineAdmin(): void
    {
        self::assertSame('lumine_admin', $this->collector->getName());
    }

    public function testCollectWithNoResources(): void
    {
        $this->registry->method('all')->willReturn([]);

        $this->collector->collect(new Request(), new Response());

        self::assertSame(0, $this->collector->getResourceCount());
        self::assertSame([], $this->collector->getResources());
        self::assertNull($this->collector->getActiveResourceSlug());
        self::assertNull($this->collector->getCurrentRoute());
    }

    public function testCollectGathersResources(): void
    {
        $resource = $this->createConfiguredMock(AbstractResource::class, [
            'getEntityClass' => \stdClass::class,
            'getLabel' => 'My Items',
        ]);

        $this->registry->method('all')->willReturn(['myitem' => $resource]);

        $this->collector->collect(new Request(), new Response());

        self::assertSame(1, $this->collector->getResourceCount());

        $resources = $this->collector->getResources();
        self::assertArrayHasKey('myitem', $resources);
        self::assertSame('myitem', $resources['myitem']['slug']);
        self::assertSame('My Items', $resources['myitem']['label']);
        self::assertSame(\stdClass::class, $resources['myitem']['entity']);
    }

    public function testCollectExtractsActiveResourceSlugFromRequest(): void
    {
        $this->registry->method('all')->willReturn([]);

        $request = new Request([], [], ['resourceSlug' => 'article', '_route' => 'admin_resource_list']);
        $this->collector->collect($request, new Response());

        self::assertSame('article', $this->collector->getActiveResourceSlug());
        self::assertSame('admin_resource_list', $this->collector->getCurrentRoute());
    }

    public function testCollectReturnsNullSlugWhenNotAdminRequest(): void
    {
        $this->registry->method('all')->willReturn([]);

        $request = new Request([], [], ['_route' => 'app_home']);
        $this->collector->collect($request, new Response());

        self::assertNull($this->collector->getActiveResourceSlug());
        self::assertSame('app_home', $this->collector->getCurrentRoute());
    }

    public function testResetClearsData(): void
    {
        $this->registry->method('all')->willReturn([]);
        $this->collector->collect(new Request(), new Response());

        self::assertSame(0, $this->collector->getResourceCount());

        $this->collector->reset();

        self::assertSame(0, $this->collector->getResourceCount());
        self::assertSame([], $this->collector->getResources());
    }

    public function testCollectMultipleResources(): void
    {
        $resource1 = $this->createConfiguredMock(AbstractResource::class, [
            'getEntityClass' => \stdClass::class,
            'getLabel' => 'Articles',
        ]);

        $resource2 = $this->createConfiguredMock(AbstractResource::class, [
            'getEntityClass' => \stdClass::class,
            'getLabel' => 'Users',
        ]);

        $this->registry->method('all')->willReturn([
            'article' => $resource1,
            'user' => $resource2,
        ]);

        $this->collector->collect(new Request(), new Response());

        self::assertSame(2, $this->collector->getResourceCount());
        self::assertCount(2, $this->collector->getResources());
    }

    public function testExecutionTimeIsCollected(): void
    {
        $this->registry->method('all')->willReturn([]);

        $request = new Request();
        $request->server->set('REQUEST_TIME_FLOAT', microtime(true) - 0.5);
        $this->collector->collect($request, new Response());

        self::assertNotNull($this->collector->getExecutionTimeMs());
        self::assertGreaterThan(0.0, $this->collector->getExecutionTimeMs());
    }
}
