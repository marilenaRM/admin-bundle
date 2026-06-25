<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class KeyValueEntry extends AbstractEntry
{
    /** @return array<array-key, mixed> */
    public function pairs(mixed $state): array
    {
        if (null === $state) {
            return [];
        }

        if ($state instanceof \Traversable) {
            return iterator_to_array($state);
        }

        if (!\is_array($state)) {
            throw new \LogicException('A key-value infolist entry state must be an array or Traversable.');
        }

        return $state;
    }

    /** @return array<string, mixed> */
    public function buildRenderedData(object $record, \Symfony\Component\PropertyAccess\PropertyAccessorInterface $accessor): array
    {
        $state = $this->resolveState($record, $accessor);
        $pairs = $this->pairs($state);

        return [
            'entry' => $this,
            'state' => InfolistRenderer::normalizeState($state),
            'empty' => [] === $pairs,
            'type' => 'key_value',
            'pairs' => $pairs,
        ];
    }
}
