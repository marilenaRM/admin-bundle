<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilters;
use Sensiolabs\LumineAdminBundle\Resource\ResourceListState;

final class StatsCard implements ResolvableWidgetInterface
{
    private int|float|string|\Closure $rawValue = 0;
    private int|float|string $resolvedValue = 0;
    private ?float $trend = null;
    private ?string $icon = null;
    private ?string $description = null;

    private function __construct(
        private readonly string $label,
    ) {}

    public static function make(string $label): self
    {
        return new self($label);
    }

    /**
     * @deprecated since LumineAdminBundle 1.x, use make() instead.
     */
    public static function new(string $label): self
    {
        trigger_error(sprintf('Calling %s::new() is deprecated, use %s::make() instead.', self::class, self::class), \E_USER_DEPRECATED);

        return self::make($label);
    }

    public function withValue(int|float|string|\Closure $value): self
    {
        $this->rawValue = $value;
        if (!$value instanceof \Closure) {
            $this->resolvedValue = $value;
        }

        return $this;
    }

    public function withTrend(float $value): self
    {
        $this->trend = $value;

        return $this;
    }

    public function withIcon(string $name): self
    {
        $this->icon = $name;

        return $this;
    }

    public function withDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function resolve(EntityManagerInterface $em, ?DashboardFilters $filters): void
    {
        $this->resolveValue($em, $filters);
    }

    public function resolveCallable(EntityManagerInterface $em, ?DashboardFilters $filters = null): void
    {
        $this->resolve($em, $filters);
    }

    public function resolveResourceCallable(EntityManagerInterface $em, ResourceListState $state): void
    {
        $this->resolveValue($em, $state);
    }

    public function getType(): string
    {
        return 'stats_card';
    }

    public function getTemplate(): string
    {
        return '@LumineAdmin/components/widgets/stats_card.html.twig';
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getValue(): int|float|string
    {
        return $this->resolvedValue;
    }

    public function getTrend(): ?float
    {
        return $this->trend;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    private function resolveValue(EntityManagerInterface $em, DashboardFilters|ResourceListState|null $context): void
    {
        if (!$this->rawValue instanceof \Closure) {
            return;
        }

        $resolved = ($this->rawValue)($em, $context);
        if (!is_int($resolved) && !is_float($resolved) && !is_string($resolved)) {
            throw new \UnexpectedValueException(sprintf(
                'StatsCard "%s" callable must return int, float or string, got %s.',
                $this->label,
                get_debug_type($resolved),
            ));
        }
        $this->resolvedValue = $resolved;
    }
}
