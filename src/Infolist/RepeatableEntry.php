<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class RepeatableEntry extends AbstractEntry
{
    /** @var list<EntryInterface> */
    private array $schema = [];

    /** @param list<EntryInterface> $schema */
    public function schema(array $schema): self
    {
        $this->schema = array_values($schema);

        return $this;
    }

    /** @return list<EntryInterface> */
    public function getSchema(): array
    {
        return $this->schema;
    }

    /** @return list<mixed> */
    public function items(mixed $state): array
    {
        if (null === $state) {
            return [];
        }

        if ($state instanceof \Traversable) {
            return array_values(iterator_to_array($state, false));
        }

        if (!\is_array($state)) {
            throw new \LogicException('A repeatable infolist entry state must be an array or Traversable.');
        }

        return array_values($state);
    }
}
