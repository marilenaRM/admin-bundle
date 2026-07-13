<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Criteria;

/**
 * Marker interface for a neutral, ORM-agnostic criteria expression.
 *
 * Implementations are pure data (value objects) describing a filtering
 * intent. A data provider is responsible for translating them into its
 * own storage layer (DQL, SQL, an in-memory predicate, etc.).
 */
interface Expression
{
}
