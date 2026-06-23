<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ActionCollection implements \Countable, \IteratorAggregate
{
    /** @var ActionInterface[] */
    private array $actions = [];

    private function __construct() {}

    /** @param ActionInterface[] $actions */
    public static function make(array $actions = []): self
    {
        $collection = new self();
        foreach ($actions as $action) {
            $collection->add($action);
        }
        return $collection;
    }

    public function add(ActionInterface $action): self
    {
        $this->actions[$action->getName()] = $action;
        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->actions[$name]);
    }

    public function get(string $name): ActionInterface
    {
        return $this->actions[$name] ?? throw new \InvalidArgumentException(sprintf('Action "%s" not found.', $name));
    }

    /** @return ActionInterface[] */
    public function all(): array
    {
        return $this->actions;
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
