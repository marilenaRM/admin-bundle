<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures;

use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\InMemoryCriteriaEvaluator;

/**
 * In-memory {@see DataQueryInterface} for DB-free testing.
 *
 * A named {@see GenericDataQuery} that records the neutral criteria expressions
 * produced by filters. It exposes {@see self::matches()} so filter tests can
 * evaluate a single record directly; the evaluation itself is delegated to
 * {@see InMemoryCriteriaEvaluator}, the same logic {@see InMemoryDataProvider}
 * applies when it EXECUTES a query (production code passes a plain
 * GenericDataQuery, so the provider must evaluate that type, not this subclass).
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
        return InMemoryCriteriaEvaluator::matches($this, $record);
    }
}
