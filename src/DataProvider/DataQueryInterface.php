<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Expression;

/**
 * Represents an ORM-agnostic query descriptor.
 *
 * Each mutating method returns a new instance (immutable builder pattern)
 * so that queries can be safely composed and reused.
 */
interface DataQueryInterface
{
    /**
     * Returns the FQCN of the resource being queried.
     */
    public function getResourceClass(): string;

    /**
     * Adds a neutral criteria expression to the query.
     *
     * The concrete implementation is responsible for translating it to its
     * storage layer.
     */
    public function where(Expression $expression): static;

    /**
     * Adds a filter criterion to the query.
     *
     * @param string $field    Property name on the resource class.
     * @param string $operator Comparison operator (e.g. "=", "LIKE", ">", "IN").
     * @param mixed  $value    The value to compare against.
     */
    public function addCriteria(string $field, string $operator, mixed $value): static;

    /**
     * Adds an ordering directive to the query.
     *
     * @param string $direction "ASC" or "DESC"
     */
    public function addSort(string $field, string $direction): static;

    /**
     * Sets the current page and number of items per page.
     *
     * @param int $page         1-based page number (must be ≥ 1).
     * @param int $itemsPerPage Maximum items to return per page (must be ≥ 1).
     *
     * @throws \InvalidArgumentException When $page < 1 or $itemsPerPage < 1.
     */
    public function setPage(int $page, int $itemsPerPage): static;

    /**
     * Returns the current 1-based page number.
     */
    public function getPage(): int;

    /**
     * Returns the maximum number of items per page.
     */
    public function getItemsPerPage(): int;
}
