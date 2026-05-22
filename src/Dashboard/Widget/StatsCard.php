<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

final class StatsCard implements WidgetInterface
{
    private ?string $description = null;

    private function __construct(
        private readonly string $label,
        private readonly int|float|string $value,
    ) {}

    public static function new(string $label, int|float|string $value): self
    {
        return new self($label, $value);
    }

    public function withDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getType(): string
    {
        return 'stats_card';
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getValue(): int|float|string
    {
        return $this->value;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }
}
