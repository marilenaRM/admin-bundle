<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ModalActionCollection implements \Countable, \IteratorAggregate
{
    /** @var array<string, ModalAction> */
    private array $actions = [];

    private function __construct() {}

    /** @param ModalAction[] $actions */
    public static function make(array $actions = []): self
    {
        $collection = new self();
        foreach ($actions as $action) {
            $collection->add($action);
        }

        return $collection;
    }

    public function add(ModalAction $action): self
    {
        $this->actions[$action->getName()] = $action;

        return $this;
    }

    /** @return array<string, ModalAction> */
    public function all(): array
    {
        return $this->actions;
    }

    public function has(string $name): bool
    {
        return isset($this->actions[$name]);
    }

    public function get(string $name): ModalAction
    {
        return $this->actions[$name] ?? throw new \InvalidArgumentException(sprintf('Modal action "%s" not found.', $name));
    }

    public function isEmpty(): bool
    {
        return $this->actions === [];
    }

    public function count(): int
    {
        return \count($this->actions);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator(array_values($this->actions));
    }
}
