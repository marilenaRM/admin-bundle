<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;

/**
 * @internal Shared implementation for the built-in chart widgets.
 */
abstract class AbstractChartWidget implements ChartWidgetInterface, ResolvableWidgetInterface
{
    private array|\Closure $rawData = [];
    private array $resolvedData = [];
    private array $colors = [];

    final protected function __construct(
        private readonly string $label,
    ) {}

    final public function resolve(EntityManagerInterface $em, ?DashboardFilters $filters): void
    {
        if ($this->rawData instanceof \Closure) {
            $this->resolvedData = ($this->rawData)($em, $filters);
        }
    }

    final public function resolveCallable(EntityManagerInterface $em, ?DashboardFilters $filters = null): void
    {
        $this->resolve($em, $filters);
    }

    final public function getLabel(): string
    {
        return $this->label;
    }

    final public function getLabels(): array
    {
        return array_keys($this->resolvedData);
    }

    final public function getValues(): array
    {
        return array_values($this->resolvedData);
    }

    final public function getColors(): array
    {
        return $this->colors;
    }

    final protected function setData(array|\Closure $data): void
    {
        $this->rawData = $data;
        if (!$data instanceof \Closure) {
            $this->resolvedData = $data;
        }
    }

    final protected function setColors(array $colors): void
    {
        $this->colors = $colors;
    }
}
