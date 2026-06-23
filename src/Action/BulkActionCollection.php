<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class BulkActionCollection implements \Countable, \IteratorAggregate
{
    /** @var array<string, BulkActionInterface> */
    private array $actions = [];

    private function __construct() {}

    /** @param BulkActionInterface[] $actions */
    public static function make(array $actions = []): self
    {
        $collection = new self();
        foreach ($actions as $action) {
            $collection->add($action);
        }
        return $collection;
    }

    public function add(BulkActionInterface $action): self
    {
        $this->actions[$action->getName()] = $action;
        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->actions[$name]);
    }

    public function get(string $name): BulkActionInterface
    {
        return $this->actions[$name] ?? throw new \InvalidArgumentException(sprintf('Bulk action "%s" not found.', $name));
    }

    /** @return array<string, BulkActionInterface> */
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
