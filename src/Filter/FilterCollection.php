<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

final class FilterCollection implements \Countable, \IteratorAggregate
{
    /** @var array<string, FilterInterface> */
    private array $filters = [];

    private function __construct() {}

    /** @param FilterInterface[] $filters */
    public static function make(array $filters = []): self
    {
        $collection = new self();
        foreach ($filters as $filter) {
            $collection->add($filter);
        }

        return $collection;
    }

    public function add(FilterInterface $filter): self
    {
        $this->filters[$filter->getName()] = $filter;

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->filters[$name]);
    }

    public function get(string $name): FilterInterface
    {
        return $this->filters[$name] ?? throw new \InvalidArgumentException(sprintf('Filter "%s" not found.', $name));
    }

    /** @return FilterInterface[] */
    public function all(): array
    {
        return array_values($this->filters);
    }

    public function count(): int
    {
        return \count($this->filters);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->all());
    }
}
