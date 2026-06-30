<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class AdminAction
{
    public function __construct(
        public readonly string $routePath,
        public readonly string $routeName,
        public readonly string $routeMethod = 'GET',
        public readonly ?string $dashboard = null,
    ) {}
}
