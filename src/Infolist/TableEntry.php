<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class TableEntry extends AbstractEntry
{
    /** @var list<EntryInterface> */
    private array $columns = [];

    /** @param list<EntryInterface> $columns */
    public function columns(array $columns): self
    {
        $this->columns = array_values($columns);

        return $this;
    }

    /** @return list<EntryInterface> */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /** @return list<mixed> */
    public function rows(mixed $state): array
    {
        if (null === $state) {
            return [];
        }

        if ($state instanceof \Traversable) {
            return array_values(iterator_to_array($state, false));
        }

        if (!\is_array($state)) {
            throw new \LogicException('A table infolist entry state must be an array or Traversable.');
        }

        return array_values($state);
    }

    /**
     * Returns partial data; the InfolistRenderer must expand '_raw_rows' and '_columns' into 'rows'.
     *
     * @return array<string, mixed>
     */
    public function buildRenderedData(object $record, \Symfony\Component\PropertyAccess\PropertyAccessorInterface $accessor): array
    {
        $state = $this->resolveState($record, $accessor);
        $rawRows = $this->rows($state);

        return [
            'entry' => $this,
            'state' => InfolistRenderer::normalizeState($state),
            'empty' => [] === $rawRows,
            'type' => 'table',
            'columns' => $this->getColumns(),
            '_raw_rows' => $rawRows,
            '_columns' => $this->getColumns(),
        ];
    }
}
