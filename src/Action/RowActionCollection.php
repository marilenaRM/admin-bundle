<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class RowActionCollection implements \Countable, \IteratorAggregate
{
    /** @var array<string, RowAction> */
    private array $actions = [];

    private function __construct() {}

    /** @param RowAction[] $actions */
    public static function make(array $actions = []): self
    {
        $collection = new self();
        foreach ($actions as $action) {
            $collection->add($action);
        }
        return $collection;
    }

    public function add(RowAction $action): self
    {
        $this->actions[$action->getName()] = $action;
        return $this;
    }

    /** @return array<string, RowAction> */
    public function all(): array
    {
        return $this->actions;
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
