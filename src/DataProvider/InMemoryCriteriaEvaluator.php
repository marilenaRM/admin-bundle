<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;

/**
 * Evaluates a neutral {@see GenericDataQuery}'s criteria expressions against
 * plain objects in memory — the ORM-agnostic counterpart of
 * {@see \Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery}'s
 * translation to DQL.
 *
 * Public API: any custom {@see DataProviderInterface} implementation (in-memory,
 * remote API, file-backed, ...) that receives a plain GenericDataQuery from the
 * bundle can reuse this evaluator instead of reimplementing criteria matching.
 * Only simple comparisons are supported; association and collection criteria
 * throw (a real ORM-backed provider is required for those).
 */
class InMemoryCriteriaEvaluator
{
    /**
     * Returns true when the record satisfies every recorded expression (ANDed).
     */
    public static function matches(GenericDataQuery $query, object $record): bool
    {
        foreach ($query->getExpressions() as $expression) {
            if (!self::evaluate($expression, $record, $query->getAlias())) {
                return false;
            }
        }

        return true;
    }

    private static function evaluate(Expression $expression, object $record, string $alias): bool
    {
        if ($expression instanceof CompositeExpression) {
            if ($expression->expressions === []) {
                return true;
            }
            foreach ($expression->expressions as $child) {
                $result = self::evaluate($child, $record, $alias);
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

        return self::evaluateComparison($expression, $record, $alias);
    }

    private static function evaluateComparison(Comparison $comparison, object $record, string $alias): bool
    {
        $property = self::propertyName($comparison->field, $alias);
        $actual = $record->{$property} ?? null;
        $actual = $actual instanceof \BackedEnum ? $actual->value : $actual;
        $expected = $comparison->value;
        $decimal = $comparison->valueType === ValueType::Decimal;

        return match ($comparison->operator) {
            Operator::IsNull => $actual === null,
            Operator::IsNotNull => $actual !== null,
            Operator::Equal => $decimal ? self::numericEquals($actual, $expected) : $actual === $expected,
            Operator::NotEqual => $decimal ? !self::numericEquals($actual, $expected) : $actual !== $expected,
            Operator::GreaterThan => self::compare($actual, $expected, $decimal) > 0,
            Operator::GreaterThanOrEqual => self::compare($actual, $expected, $decimal) >= 0,
            Operator::LessThan => self::compare($actual, $expected, $decimal) < 0,
            Operator::LessThanOrEqual => self::compare($actual, $expected, $decimal) <= 0,
            Operator::In => \is_array($expected) && \in_array($actual, $expected, false),
            Operator::NotIn => !\is_array($expected) || !\in_array($actual, $expected, false),
            Operator::Contains => str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::NotContains => !str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::StartsWith => str_starts_with(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::EndsWith => str_ends_with(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
            Operator::Between => self::between($actual, $expected, $decimal),
        };
    }

    /**
     * @param array{0: mixed, 1: mixed}|mixed $bounds
     */
    private static function between(mixed $actual, mixed $bounds, bool $decimal): bool
    {
        if (!\is_array($bounds)) {
            return false;
        }
        [$from, $to] = [$bounds[0] ?? null, $bounds[1] ?? null];

        return self::compare($actual, $from, $decimal) >= 0 && self::compare($actual, $to, $decimal) <= 0;
    }

    private static function compare(mixed $a, mixed $b, bool $decimal): int
    {
        if ($decimal || (is_numeric($a) && is_numeric($b))) {
            return (float) $a <=> (float) $b;
        }

        return $a <=> $b;
    }

    private static function numericEquals(mixed $a, mixed $b): bool
    {
        return (float) $a === (float) $b;
    }

    /**
     * Applies all recorded sorts as a stable multi-key sort.
     *
     * @param list<object> $records
     *
     * @return list<object>
     */
    public static function sort(GenericDataQuery $query, array $records): array
    {
        $sorts = $query->getSorts();

        if ($sorts === []) {
            return array_values($records);
        }

        $alias = $query->getAlias();

        $tagged = [];
        foreach ($records as $index => $record) {
            $tagged[] = ['index' => $index, 'record' => $record];
        }

        usort($tagged, static function (array $a, array $b) use ($sorts, $alias): int {
            foreach ($sorts as $sort) {
                $property = self::propertyName($sort['field'], $alias);
                $va = $a['record']->{$property} ?? null;
                $vb = $b['record']->{$property} ?? null;

                $cmp = match (true) {
                    $va instanceof \DateTimeInterface && $vb instanceof \DateTimeInterface => $va <=> $vb,
                    $va instanceof \BackedEnum && $vb instanceof \BackedEnum => strcmp((string) $va->value, (string) $vb->value),
                    is_numeric($va) && is_numeric($vb) => (float) $va <=> (float) $vb,
                    default => strcmp((string) $va, (string) $vb),
                };

                if ($sort['direction'] === 'DESC') {
                    $cmp *= -1;
                }

                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return $a['index'] <=> $b['index'];
        });

        return array_map(static fn (array $entry): object => $entry['record'], $tagged);
    }

    /**
     * Resolves a query field reference (e.g. "e.name") to a plain property name,
     * stripping the alias prefix. Shared with {@see InMemoryDataProvider} sorting.
     */
    public static function propertyName(string $field, string $alias): string
    {
        $prefix = $alias . '.';
        if (str_starts_with($field, $prefix)) {
            return substr($field, \strlen($prefix));
        }

        $dot = strrpos($field, '.');

        return $dot === false ? $field : substr($field, $dot + 1);
    }
}
