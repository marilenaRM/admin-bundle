<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Registry;

use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

interface ResourceRegistryInterface
{
    /** @return AbstractResource[] */
    public function all(): array;

    public function getBySlug(string $slug): AbstractResource;

    public function has(string $slug): bool;

    /** @param class-string $class */
    public function getByClass(string $class): ?AbstractResource;
}
