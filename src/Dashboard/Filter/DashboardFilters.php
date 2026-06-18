<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Filter;

/**
 * Holds the resolved filter values for a single dashboard request.
 *
 * Implements \IteratorAggregate so that Twig `{% for %}` loops work safely
 * (Twig silently renders nothing on non-Traversable objects).
 *
 * @implements \ArrayAccess<string, mixed>
 * @implements \IteratorAggregate<string, mixed>
 */
final class DashboardFilters implements \ArrayAccess, \IteratorAggregate
{
    /**
     * @param array<string, mixed> $values Keyed by filter name.
     */
    public function __construct(private array $values = []) {}

    /**
     * Builds a DashboardFilters instance from raw query parameters.
     *
     * Only keys declared in $filterDefinitions are kept; unknown keys are
     * silently ignored to prevent query-string injection.
     *
     * @param array<string, mixed>  $queryParams
     * @param DashboardFilter[]     $filterDefinitions
     */
    public static function fromRequest(array $queryParams, array $filterDefinitions): self
    {
        /** @var array<string, string> $rawDf */
        $rawDf = $queryParams['df'] ?? [];
        $values = [];

        foreach ($filterDefinitions as $filter) {
            $name = $filter->getName();
            $values[$name] = (string) ($rawDf[$name] ?? '');
        }

        return new self($values);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->values[$name] ?? $default;
    }

    public function has(string $name): bool
    {
        return isset($this->values[$name]);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values;
    }

    /** @return \ArrayIterator<string, mixed> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->values);
    }

    // --- ArrayAccess ---

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->values[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->values[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->values[] = $value;
        } else {
            $this->values[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->values[$offset]);
    }
}
