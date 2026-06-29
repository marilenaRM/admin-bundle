<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

interface FilterInterface
{
    public function getName(): string;

    public function getLabel(): string;

    public function getType(): string;

    public function apply(DataQueryInterface $query, mixed $value): void;

    public function isEmpty(mixed $value): bool;

    /** @param array<string, mixed> $filters */
    public function extractFromFilters(array $filters): mixed;
}
