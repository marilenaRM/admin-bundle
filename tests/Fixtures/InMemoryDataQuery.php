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
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;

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
final class InMemoryDataQuery extends GenericDataQuery
{
    public function __construct(string $resourceClass = '', string $alias = 'e')
    {
        parent::__construct($resourceClass, $alias);
    }

    /**
     * Evaluates all recorded expressions (ANDed) against a single record.
     */
    public function matches(object $record): bool
    {
        foreach ($this->getExpressions() as $expression) {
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
        $prefix = $this->getAlias() . '.';
        if (str_starts_with($field, $prefix)) {
            return substr($field, \strlen($prefix));
        }

        $dot = strrpos($field, '.');

        return $dot === false ? $field : substr($field, $dot + 1);
    }
}
