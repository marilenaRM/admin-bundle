<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsAdminPage
{
    public function __construct(
        public readonly string $route,
        public readonly string $title,
        public readonly string $label = '',
        public readonly string $icon = 'document-text',
        public readonly int $order = 0,
        public readonly string $group = '',
        public readonly ?string $role = null,
    ) {}
}
