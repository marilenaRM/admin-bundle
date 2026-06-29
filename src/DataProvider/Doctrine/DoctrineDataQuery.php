<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Doctrine;

use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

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
