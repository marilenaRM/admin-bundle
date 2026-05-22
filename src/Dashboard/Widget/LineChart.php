<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

final class LineChart implements ChartWidgetInterface
{
    private array $data = [];
    private array $colors = [];

    private function __construct(
        private readonly string $label,
    ) {}

    public static function new(string $label): self
    {
        return new self($label);
    }

    public function withData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function withColors(array $colors): self
    {
        $this->colors = $colors;

        return $this;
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
        return array_keys($this->data);
    }

    public function getValues(): array
    {
        return array_values($this->data);
    }

    public function getColors(): array
    {
        return $this->colors;
    }
}
