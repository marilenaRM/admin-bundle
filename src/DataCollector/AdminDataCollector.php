<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataCollector;

use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;

/**
 * Collects debug data for the Symfony Profiler panel.
 *
 * Gathered data:
 * - all registered resources (slug, label, entity class)
 * - the active resource slug for the current request (if any)
 * - the current admin action (route attribute _route)
 * - request execution time (from REQUEST_TIME_FLOAT)
 */
final class AdminDataCollector extends DataCollector
{
    public function __construct(private readonly ResourceRegistry $registry) {}

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        $resources = [];
        foreach ($this->registry->all() as $slug => $resource) {
            $resources[$slug] = [
                'slug' => $slug,
                'label' => $resource->getLabel(),
                'entity' => $resource->getEntityClass(),
            ];
        }

        $activeResourceSlug = $request->attributes->getString('resourceSlug') ?: null;
        $currentRoute = $request->attributes->getString('_route') ?: null;

        $startTime = $request->server->get('REQUEST_TIME_FLOAT');
        $executionTime = \is_float($startTime) ? round((microtime(true) - $startTime) * 1000, 2) : null;

        $this->data = [
            'resources' => $resources,
            'resource_count' => \count($resources),
            'active_resource_slug' => $activeResourceSlug,
            'current_route' => $currentRoute,
            'execution_time_ms' => $executionTime,
        ];
    }

    public function getName(): string
    {
        return 'lumine_admin';
    }

    public function reset(): void
    {
        $this->data = [];
    }

    /** @return array<string, array{slug: string, label: string, entity: string}> */
    public function getResources(): array
    {
        return $this->data['resources'] ?? [];
    }

    public function getResourceCount(): int
    {
        return $this->data['resource_count'] ?? 0;
    }

    public function getActiveResourceSlug(): ?string
    {
        return $this->data['active_resource_slug'] ?? null;
    }

    public function getCurrentRoute(): ?string
    {
        return $this->data['current_route'] ?? null;
    }

    public function getExecutionTimeMs(): ?float
    {
        return $this->data['execution_time_ms'] ?? null;
    }
}
