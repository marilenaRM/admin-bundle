<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Routing;

/**
 * Holds metadata for all controller methods annotated with #[AdminAction].
 *
 * Populated at compile time by AdminActionPass.
 *
 * @phpstan-type AdminActionEntry array{controller: string, routePath: string, routeName: string, routeMethod: string, dashboard: string|null}
 */
final class AdminActionRegistry
{
    /** @param list<AdminActionEntry> $actions */
    public function __construct(private readonly array $actions = []) {}

    /** @return list<AdminActionEntry> */
    public function all(): array
    {
        return $this->actions;
    }
}
