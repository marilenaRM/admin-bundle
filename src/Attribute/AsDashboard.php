<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsDashboard
{
    public function __construct(
        public readonly string $slug = '',
        public readonly string $label = '',
        public readonly string $icon = 'heroicons:squares-2x2',
        public readonly ?string $requiredRole = null,
        public readonly bool $default = false,
    ) {}
}
