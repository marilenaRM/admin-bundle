<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ActionGroupCollection implements \IteratorAggregate, \Countable
{
    /** @var array<string, ActionGroup> */
    private array $groups = [];

    private function __construct() {}

    /** @param ActionGroup[] $groups */
    public static function make(array $groups = []): self
    {
        $collection = new self();
        foreach ($groups as $group) {
            $collection->add($group);
        }

        return $collection;
    }

    public function add(ActionGroup $group): self
    {
        $this->groups[$group->getName()] = $group;

        return $this;
    }

    /** @return ActionGroup[] */
    public function all(): array
    {
        $list = array_values($this->groups);
        usort($list, fn ($a, $b) => $a->getOrder() <=> $b->getOrder());

        return $list;
    }

    public function isEmpty(): bool
    {
        return $this->groups === [];
    }

    public function count(): int
    {
        return \count($this->groups);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->all());
    }
}
