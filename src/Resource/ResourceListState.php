<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Resource;

/**
 * Immutable state of a resource list, passed to list widget callbacks.
 */
final readonly class ResourceListState
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        private string $search = '',
        private array $filters = [],
        private bool $showDeleted = false,
        private ?string $activeTab = null,
    ) {}

    public function getSearch(): string
    {
        return $this->search;
    }

    /** @return array<string, mixed> */
    public function getFilters(): array
    {
        return $this->filters;
    }

    public function isShowingDeleted(): bool
    {
        return $this->showDeleted;
    }

    public function getActiveTab(): ?string
    {
        return $this->activeTab;
    }

    /**
     * @return array{q: string, filters: array<string, mixed>, showDeleted: bool}
     */
    public function toCriteria(): array
    {
        return [
            'q' => $this->search,
            'filters' => $this->filters,
            'showDeleted' => $this->showDeleted,
        ];
    }
}
