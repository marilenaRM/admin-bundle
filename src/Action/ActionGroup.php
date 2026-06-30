<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ActionGroup
{
    private string $label = '...';
    private string $icon = 'ellipsis-horizontal';
    private string $color = 'gray';
    private int $order = 0;
    private string|object|null $requiredRole = null;
    /** @var array<int, RowAction|ModalAction> */
    private array $items = [];

    private function __construct(private readonly string $name)
    {
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function setColor(string $color): static
    {
        $this->color = $color;

        return $this;
    }

    public function setOrder(int $order): static
    {
        $this->order = $order;

        return $this;
    }

    public function requireRole(string|object $role): static
    {
        $this->requiredRole = $role;

        return $this;
    }

    public function add(RowAction|ModalAction $action): static
    {
        $this->items[] = $action;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function getRequiredRole(): string|object|null
    {
        return $this->requiredRole;
    }

    /**
     * @return array<int, RowAction|ModalAction>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /** @return RowAction[] */
    public function getRowActions(): array
    {
        return array_values(array_filter($this->items, fn ($i) => $i instanceof RowAction));
    }

    /** @return ModalAction[] */
    public function getModalActions(): array
    {
        return array_values(array_filter($this->items, fn ($i) => $i instanceof ModalAction));
    }
}
