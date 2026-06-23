<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Table;

final class TableGroupCollection implements \IteratorAggregate, \Countable
{
    /** @var array<string, TableGroup> */
    private array $groups = [];

    /** @param TableGroup[] $groups */
    public static function make(array $groups = []): self
    {
        $collection = new self();
        foreach ($groups as $group) {
            $collection->add($group);
        }

        return $collection;
    }

    public function add(TableGroup $group): void
    {
        $this->groups[$group->getField()] = $group;
    }

    /** @return TableGroup[] */
    public function all(): array
    {
        return array_values($this->groups);
    }

    public function has(string $field): bool
    {
        return isset($this->groups[$field]);
    }

    public function get(string $field): TableGroup
    {
        if (!isset($this->groups[$field])) {
            throw new \InvalidArgumentException(sprintf('TableGroup for field "%s" not found.', $field));
        }

        return $this->groups[$field];
    }

    public function isEmpty(): bool
    {
        return [] === $this->groups;
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->all());
    }

    public function count(): int
    {
        return \count($this->groups);
    }
}
