<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;

/**
 * ORM-agnostic implementation of DataQueryInterface.
 *
 * Unlike {@see \Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery},
 * which wraps a Doctrine QueryBuilder and translates criteria to DQL as they are
 * recorded, this is a plain data carrier: it accumulates criteria expressions,
 * sorts, and pagination state without any query engine attached. The bundle
 * builds and passes it; the {@see DataProviderInterface} implementation is
 * responsible for executing it (filtering, sorting, paginating) against its
 * own storage layer.
 *
 * Note: Like DoctrineDataQuery, and despite the interface's immutable-sounding
 * docblock, this implementation mutates its own state and returns $this.
 *
 * Not final: test fixtures (e.g. InMemoryDataQuery) extend it to add an
 * in-memory evaluation surface on top of the same storage/accumulation logic.
 */
class GenericDataQuery implements DataQueryInterface
{
    private int $page = 1;
    private int $itemsPerPage = 25;

    /** @var list<Expression> */
    private array $expressions = [];

    /** @var list<array{field: string, direction: string}> */
    private array $sorts = [];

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
        $this->sorts[] = ['field' => $field, 'direction' => strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC'];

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

    /**
     * Returns the recorded criteria expressions, for ORM-agnostic consumers
     * (e.g. an in-memory provider) that execute the query themselves.
     *
     * @return list<Expression>
     */
    public function getExpressions(): array
    {
        return $this->expressions;
    }

    /**
     * Returns the recorded ordering directives, in the order they were added.
     *
     * @return list<array{field: string, direction: string}>
     */
    public function getSorts(): array
    {
        return $this->sorts;
    }

    public function getAlias(): string
    {
        return $this->alias;
    }
}
