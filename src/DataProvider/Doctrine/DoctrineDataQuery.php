<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;

/**
 * Doctrine ORM implementation of DataQueryInterface.
 *
 * Wraps a Doctrine QueryBuilder and exposes it via getQueryBuilder() for
 * Doctrine-specific consumers (e.g. internal filters). ORM-agnostic code
 * should only use the DataQueryInterface API.
 *
 * Note: Unlike the interface's immutable contract, this implementation applies
 * mutations eagerly on the underlying (mutable) QueryBuilder and returns $this.
 * This reflects Doctrine's own mutable builder pattern.
 */
final class DoctrineDataQuery implements DataQueryInterface
{
    private int $page = 1;
    private int $itemsPerPage = 25;

    public function __construct(
        private readonly QueryBuilder $queryBuilder,
    ) {
    }

    /**
     * Returns the FQCN of the root entity from the underlying QueryBuilder.
     *
     * Returns an empty string if the QueryBuilder has no root entity registered
     * (e.g. a custom QB built without createQueryBuilder()). Callers that depend
     * on a non-empty value should guard against this case.
     */
    public function getResourceClass(): string
    {
        $rootEntities = $this->queryBuilder->getRootEntities();

        return $rootEntities[0] ?? '';
    }

    /**
     * Translates a neutral criteria expression into DQL on the underlying QueryBuilder.
     *
     * All values are bound as parameters (never inlined), and operators are resolved
     * from the {@see Operator} enum, keeping operator injection structurally impossible.
     */
    public function where(Expression $expression): static
    {
        if ($expression instanceof CollectionComparison) {
            $this->applyCollectionComparison($expression);

            return $this;
        }

        if ($expression instanceof CompositeExpression) {
            if ($expression->expressions === []) {
                return $this;
            }

            $fragments = [];
            foreach ($expression->expressions as $child) {
                $fragments[] = $this->buildComparisonFragment($this->asComparison($child));
            }

            $glue = $expression->combinator === Combinator::Or ? ' OR ' : ' AND ';
            $this->queryBuilder->andWhere('(' . implode($glue, $fragments) . ')');

            return $this;
        }

        $this->queryBuilder->andWhere($this->buildComparisonFragment($this->asComparison($expression)));

        return $this;
    }

    /**
     * Builds the DQL fragment for a Comparison, binding its parameter(s) on the QueryBuilder.
     *
     * Shared by the top-level Comparison path and by composite children so both emit
     * identical per-operator DQL.
     */
    private function buildComparisonFragment(Comparison $comparison): string
    {
        $ref = $comparison->association ? \sprintf('IDENTITY(%s)', $comparison->field) : $comparison->field;

        if ($comparison->operator === Operator::IsNull) {
            return $ref . ' IS NULL';
        }
        if ($comparison->operator === Operator::IsNotNull) {
            return $ref . ' IS NOT NULL';
        }

        if ($comparison->operator === Operator::Between) {
            /** @var array{0: mixed, 1: mixed} $bounds */
            $bounds = (array) $comparison->value;
            $type = $comparison->valueType === ValueType::Decimal ? Types::DECIMAL : null;
            $from = $this->nextParameterName($comparison->field) . '_from';
            $this->queryBuilder->setParameter($from, $bounds[0] ?? null, $type);
            $to = $this->nextParameterName($comparison->field) . '_to';
            $this->queryBuilder->setParameter($to, $bounds[1] ?? null, $type);

            return \sprintf('%s BETWEEN :%s AND :%s', $ref, $from, $to);
        }

        if (\in_array($comparison->operator, [Operator::Contains, Operator::NotContains], true)) {
            $param = $this->nextParameterName($comparison->field);
            $this->queryBuilder->setParameter($param, LikePattern::contains((string) $comparison->value));

            return \sprintf(
                'LOWER(%s) %s LOWER(:%s)',
                $ref,
                $comparison->operator === Operator::NotContains ? 'NOT LIKE' : 'LIKE',
                $param,
            );
        }

        if (\in_array($comparison->operator, [Operator::StartsWith, Operator::EndsWith], true)) {
            $param = $this->nextParameterName($comparison->field);
            $pattern = $comparison->operator === Operator::StartsWith
                ? LikePattern::startsWith((string) $comparison->value)
                : LikePattern::endsWith((string) $comparison->value);
            $this->queryBuilder->setParameter($param, $pattern);

            return \sprintf('LOWER(%s) LIKE LOWER(:%s)', $ref, $param);
        }

        $param = $this->nextParameterName($comparison->field);

        if (\in_array($comparison->operator, [Operator::In, Operator::NotIn], true)) {
            $this->queryBuilder->setParameter($param, $comparison->value);

            return \sprintf('%s %s (:%s)', $ref, self::operatorToDql($comparison->operator), $param);
        }

        $type = $comparison->valueType === ValueType::Decimal ? Types::DECIMAL : null;
        $this->queryBuilder->setParameter($param, $comparison->value, $type);

        return \sprintf('%s %s :%s', $ref, self::operatorToDql($comparison->operator), $param);
    }

    private function applyCollectionComparison(CollectionComparison $collection): void
    {
        $joinAlias = str_replace('.', '_', $collection->association) . '_filter';
        $this->queryBuilder->innerJoin($collection->association, $joinAlias);
        $this->queryBuilder->distinct();

        $field = \sprintf('%s.%s', $joinAlias, $collection->property);
        $param = $this->nextParameterName($field);
        $this->queryBuilder->setParameter($param, $collection->value);

        if ($collection->operator === Operator::In) {
            $this->queryBuilder->andWhere(\sprintf('%s IN (:%s)', $field, $param));

            return;
        }

        $this->queryBuilder->andWhere(\sprintf('%s = :%s', $field, $param));
    }

    /**
     * @throws \InvalidArgumentException When the expression is not a plain Comparison.
     */
    private function asComparison(Expression $expression): Comparison
    {
        if (!$expression instanceof Comparison) {
            throw new \InvalidArgumentException(\sprintf(
                'Only %s nodes are supported here, %s given.',
                Comparison::class,
                $expression::class,
            ));
        }

        return $expression;
    }

    /**
     * Generates a unique parameter name from the field reference and the current
     * number of bound parameters, reusing the existing addCriteria() scheme.
     */
    private function nextParameterName(string $field): string
    {
        return 'criteria_' . substr(hash('xxh32', $field), 0, 8) . '_' . $this->queryBuilder->getParameters()->count();
    }

    private static function operatorToDql(Operator $operator): string
    {
        return match ($operator) {
            Operator::Equal => '=',
            Operator::NotEqual => '!=',
            Operator::GreaterThan => '>',
            Operator::GreaterThanOrEqual => '>=',
            Operator::LessThan => '<',
            Operator::LessThanOrEqual => '<=',
            Operator::In => 'IN',
            Operator::NotIn => 'NOT IN',
            default => throw new \LogicException(\sprintf('Operator %s is not a bare DQL operator.', $operator->name)),
        };
    }

    private const ALLOWED_OPERATORS = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'IS NULL', 'IS NOT NULL'];

    /**
     * Adds a WHERE criterion directly on the underlying QueryBuilder.
     *
     * The $field must include the entity alias (e.g. "e.name") and $operator
     * must be one of the allowed DQL comparison operators.
     *
     * @throws \InvalidArgumentException When $operator is not in the allowed list.
     */
    public function addCriteria(string $field, string $operator, mixed $value): static
    {
        if (!\in_array($operator, self::ALLOWED_OPERATORS, true)) {
            throw new \InvalidArgumentException(\sprintf(
                'Operator "%s" is not allowed. Allowed operators: %s.',
                $operator,
                implode(', ', self::ALLOWED_OPERATORS),
            ));
        }

        $param = 'criteria_' . substr(hash('xxh32', $field), 0, 8) . '_' . $this->queryBuilder->getParameters()->count();
        $this->queryBuilder
            ->andWhere(\sprintf('%s %s :%s', $field, $operator, $param))
            ->setParameter($param, $value);

        return $this;
    }

    /**
     * Adds an ORDER BY clause on the underlying QueryBuilder.
     *
     * The $field must include the entity alias (e.g. "e.createdAt").
     *
     * @param string $direction "ASC" or "DESC"
     */
    public function addSort(string $field, string $direction): static
    {
        $this->queryBuilder->addOrderBy($field, $direction);

        return $this;
    }

    /**
     * Sets the current page and applies LIMIT/OFFSET on the underlying QueryBuilder.
     *
     * @throws \InvalidArgumentException When $page < 1 or $itemsPerPage < 1.
     */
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
        $this->queryBuilder
            ->setFirstResult(($page - 1) * $itemsPerPage)
            ->setMaxResults($itemsPerPage);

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

    /**
     * Returns the underlying Doctrine QueryBuilder for Doctrine-specific operations.
     *
     * This method is intentionally NOT part of DataQueryInterface.
     * Only Doctrine-aware consumers (e.g. internal bundle filters) should call it.
     */
    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
    }
}
