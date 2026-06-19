<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\TableTab;

final class TableTabCollection implements \IteratorAggregate, \Countable
{
    /** @var array<string, TableTab> */
    private array $tabs = [];

    /** @param TableTab[] $tabs */
    public static function make(array $tabs = []): self
    {
        $collection = new self();
        foreach ($tabs as $tab) {
            $collection->add($tab);
        }

        return $collection;
    }

    public function add(TableTab $tab): self
    {
        $this->tabs[$tab->getName()] = $tab;

        return $this;
    }

    /** @return TableTab[] */
    public function all(): array
    {
        $tabs = array_values($this->tabs);
        usort($tabs, static fn (TableTab $a, TableTab $b): int => $a->getOrder() <=> $b->getOrder());

        return $tabs;
    }

    public function has(string $name): bool
    {
        return isset($this->tabs[$name]);
    }

    public function get(string $name): TableTab
    {
        if (!isset($this->tabs[$name])) {
            throw new \InvalidArgumentException(sprintf('TableTab "%s" not found.', $name));
        }

        return $this->tabs[$name];
    }

    public function isEmpty(): bool
    {
        return [] === $this->tabs;
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->all());
    }

    public function count(): int
    {
        return \count($this->tabs);
    }
}
