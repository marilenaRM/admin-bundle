<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\TableTab;

final readonly class TableTab
{
    private function __construct(
        private string $name,
        private string $label,
        private ?\Closure $queryCallback = null,
        private int $order = 0,
        private bool $showBadge = false,
    ) {}

    public static function make(string $name, string $label): self
    {
        return new self($name, $label);
    }

    public function withQuery(\Closure $callback): self
    {
        return new self($this->name, $this->label, $callback, $this->order, $this->showBadge);
    }

    public function withOrder(int $order): self
    {
        return new self($this->name, $this->label, $this->queryCallback, $order, $this->showBadge);
    }

    public function withBadge(): self
    {
        return new self($this->name, $this->label, $this->queryCallback, $this->order, true);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function showBadge(): bool
    {
        return $this->showBadge;
    }

    public function getQueryCallback(): ?\Closure
    {
        return $this->queryCallback;
    }
}
