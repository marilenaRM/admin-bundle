<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsAdminResource
{
    public function __construct(
        public readonly string $label = '',
        public readonly string $pluralLabel = '',
        public readonly string $slug = '',
        public readonly string $icon = 'squares-2x2',
        public readonly int $order = 0,
        public readonly int $perPage = 15,
        /** @var list<string> */
        public readonly array $mercureTopics = [],
    ) {}
}
