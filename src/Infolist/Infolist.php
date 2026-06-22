<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class Infolist implements \Countable, \IteratorAggregate
{
    /** @var list<InfolistItemInterface> */
    private array $items = [];

    private function __construct()
    {
    }

    /** @param list<InfolistItemInterface> $items */
    public static function make(array $items = []): self
    {
        $infolist = new self();
        foreach ($items as $item) {
            $infolist->add($item);
        }

        return $infolist;
    }

    public function add(InfolistItemInterface $item): self
    {
        $this->items[] = $item;

        return $this;
    }

    /** @return \ArrayIterator<int, InfolistItemInterface> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}
