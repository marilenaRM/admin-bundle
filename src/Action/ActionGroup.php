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
    private RowAction|ModalAction|null $primaryAction = null;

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

    /**
     * Opt-in split-button mode: this action is rendered as a standalone clickable
     * button next to the caret, while the remaining items stay in the dropdown.
     *
     * If not already present in the group (compared by instance), it is added,
     * so callers may call this directly on a fresh action without a prior add().
     */
    public function withPrimaryAction(RowAction|ModalAction $action): static
    {
        if (!\in_array($action, $this->items, true)) {
            $this->add($action);
        }

        $this->primaryAction = $action;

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

    public function getPrimaryAction(): RowAction|ModalAction|null
    {
        return $this->primaryAction;
    }

    public function hasPrimaryAction(): bool
    {
        return null !== $this->primaryAction;
    }
}
