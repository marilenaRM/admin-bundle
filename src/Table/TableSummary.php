<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Table;

final readonly class TableSummary
{
    private const array OPERATIONS = ['sum', 'avg', 'min', 'max', 'count'];

    private function __construct(private string $operation) {}

    public static function sum(): self
    {
        return new self('sum');
    }

    public static function avg(): self
    {
        return new self('avg');
    }

    public static function min(): self
    {
        return new self('min');
    }

    public static function max(): self
    {
        return new self('max');
    }

    public static function count(): self
    {
        return new self('count');
    }

    public static function from(string $operation): self
    {
        $operation = strtolower($operation);
        if (!\in_array($operation, self::OPERATIONS, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Unsupported table summary operation "%s". Expected one of: %s.',
                $operation,
                implode(', ', self::OPERATIONS),
            ));
        }

        return new self($operation);
    }

    public function getOperation(): string
    {
        return $this->operation;
    }

    public function getDoctrineFunction(): string
    {
        return strtoupper($this->operation);
    }

    /** @param list<mixed> $values */
    public function summarize(array $values): int|float|null
    {
        $values = array_values(array_filter($values, static fn (mixed $value): bool => null !== $value));

        if ('count' === $this->operation) {
            return \count($values);
        }
        if ([] === $values) {
            return null;
        }

        $numbers = array_map(static fn (mixed $value): float => (float) $value, $values);

        return match ($this->operation) {
            'sum' => array_sum($numbers),
            'avg' => array_sum($numbers) / \count($numbers),
            'min' => min($numbers),
            'max' => max($numbers),
        };
    }
}
