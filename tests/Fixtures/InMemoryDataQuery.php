<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

/**
 * In-memory {@see DataQueryInterface} for DB-free testing.
 *
 * It records the neutral criteria expressions produced by filters and can
 * evaluate the SIMPLE ones against plain objects via {@see self::matches()}.
 * Association and collection criteria are intentionally unsupported (a real
 * ORM-backed provider is required for those).
 *
 * @internal
 */
final class InMemoryDataQuery implements DataQueryInterface
{
    private int $page = 1;
    private int $itemsPerPage = 25;

    /** @var list<Expression> */
    private array $expressions = [];

    public function __construct(
        private readonly string $resourceClass = '',
        private readonly string $alias = 'e',
    ) {
    }

    public function getResourceClass(): string
    {
        return $this->resourceClass;
    }

    public function where(Expression $expression): static
    {
        $this->expressions[] = $expression;

        return $this;
    }

    public function addCriteria(string $field, string $operator, mixed $value): static
    {
        $mapped = match ($operator) {
            '=' => Operator::Equal,
            '!=', '<>' => Operator::NotEqual,
            '<' => Operator::LessThan,
            '<=' => Operator::LessThanOrEqual,
            '>' => Operator::GreaterThan,
            '>=' => Operator::GreaterThanOrEqual,
            'IN' => Operator::In,
            'NOT IN' => Operator::NotIn,
            default => null,
        };

        if ($mapped !== null) {
            $this->expressions[] = new Comparison($field, $mapped, $value);
        }

        return $this;
    }

    public function addSort(string $field, string $direction): static
    {
        return $this;
    }

    public function setPage(int $page, int $itemsPerPage): static
    {
        if ($page < 1) {
            throw new \InvalidArgumentException(\sprintf('Page must be >= 1, %d given.', $page));
        }
        if ($itemsPerPage < 1) {
            throw new \InvalidArgumentException(\sprintf('Items per page must be >= 1, %d given.', $itemsPerPage));
        }

        $this->page = $page;
        $this->itemsPerPage = $itemsPerPage;

        return $this;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getItemsPerPage(): int
    {
        return $this->itemsPerPage;
    }

    /** @return list<Expression> */
    public function getExpressions(): array
    {
        return $this->expressions;
    }

    /**
     * Evaluates all recorded expressions (ANDed) against a single record.
     */
    public function matches(object $record): bool
    {
        foreach ($this->expressions as $expression) {
            if (!$this->evaluate($expression, $record)) {
                return false;
            }
        }

        return true;
    }

    private function evaluate(Expression $expression, object $record): bool
    {
        if ($expression instanceof CompositeExpression) {
            if ($expression->expressions === []) {
                return true;
            }
            foreach ($expression->expressions as $child) {
                $result = $this->evaluate($child, $record);
                if ($expression->combinator === Combinator::Or && $result) {
                    return true;
                }
                if ($expression->combinator === Combinator::And && !$result) {
                    return false;
                }
            }

            return $expression->combinator === Combinator::And;
        }

        if ($expression instanceof CollectionComparison || ($expression instanceof Comparison && $expression->association)) {
            throw new \LogicException('Association/collection criteria are not supported by the in-memory query.');
        }

        \assert($expression instanceof Comparison);

        return $this->evaluateComparison($expression, $record);
    }

    private function evaluateComparison(Comparison $comparison, object $record): bool
    {
        $property = $this->propertyName($comparison->field);
        $actual = $record->{$property} ?? null;
        $expected = $comparison->value;
        $decimal = $comparison->valueType === ValueType::Decimal;

        return match ($comparison->operator) {
            Operator::IsNull => $actual === null,
            Operator::IsNotNull => $actual !== null,
            Operator::Equal => $decimal ? $this->numericEquals($actual, $expected) : $actual === $expected,
            Operator::NotEqual => $decimal ? !$this->numericEquals($actual, $expected) : $actual !== $expected,
            Operator::GreaterThan => $this->compare($actual, $expected, $decimal) > 0,
            Operator::GreaterThanOrEqual => $this->compare($actual, $expected, $decimal) >= 0,
            Operator::LessThan => $this->compare($actual, $expected, $decimal) < 0,
            Operator::LessThanOrEqual => $this->compare($actual, $expected, $decimal) <= 0,
            Operator::In => \is_array($expected) && \in_array($actual, $expected, false),
            Operator::NotIn => !\is_array($expected) || !\in_array($actual, $expected, false),
            Operator::Contains => str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::NotContains => !str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::StartsWith => str_starts_with(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::EndsWith => str_ends_with(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::Between => $this->between($actual, $expected, $decimal),
        };
    }

    /**
     * @param array{0: mixed, 1: mixed}|mixed $bounds
     */
    private function between(mixed $actual, mixed $bounds, bool $decimal): bool
    {
        if (!\is_array($bounds)) {
            return false;
        }
        [$from, $to] = [$bounds[0] ?? null, $bounds[1] ?? null];

        return $this->compare($actual, $from, $decimal) >= 0 && $this->compare($actual, $to, $decimal) <= 0;
    }

    private function compare(mixed $a, mixed $b, bool $decimal): int
    {
        if ($decimal || (is_numeric($a) && is_numeric($b))) {
            return (float) $a <=> (float) $b;
        }

        return $a <=> $b;
    }

    private function numericEquals(mixed $a, mixed $b): bool
    {
        return (float) $a === (float) $b;
    }

    private function propertyName(string $field): string
    {
        $prefix = $this->alias . '.';
        if (str_starts_with($field, $prefix)) {
            return substr($field, \strlen($prefix));
        }

        $dot = strrpos($field, '.');

        return $dot === false ? $field : substr($field, $dot + 1);
    }
}
