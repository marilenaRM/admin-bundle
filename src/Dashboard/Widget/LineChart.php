<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

use Doctrine\ORM\EntityManagerInterface;

final class LineChart implements ChartWidgetInterface
{
    private array|\Closure $rawData = [];
    private array $resolvedData = [];
    private array $colors = [];

    private function __construct(
        private readonly string $label,
    ) {}

    public static function new(string $label): self
    {
        return new self($label);
    }

    public function withData(array|\Closure $data): self
    {
        $this->rawData = $data;
        if (!$data instanceof \Closure) {
            $this->resolvedData = $data;
        }

        return $this;
    }

    public function withColors(array $colors): self
    {
        $this->colors = $colors;

        return $this;
    }

    public function resolveCallable(EntityManagerInterface $em): void
    {
        if ($this->rawData instanceof \Closure) {
            $this->resolvedData = ($this->rawData)($em);
        }
    }

    public function getType(): string
    {
        return 'line_chart';
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getLabels(): array
    {
        return array_keys($this->resolvedData);
    }

    public function getValues(): array
    {
        return array_values($this->resolvedData);
    }

    public function getColors(): array
    {
        return $this->colors;
    }
}
