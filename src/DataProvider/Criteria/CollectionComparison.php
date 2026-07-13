<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Criteria;

/**
 * A comparison over a to-many association that requires a join.
 *
 * This is the one structural case a plain {@see Comparison} cannot carry:
 * a Doctrine provider joins the association, marks the query distinct, then
 * compares the joined property. In-memory providers may reject it.
 */
final readonly class CollectionComparison implements Expression
{
    /**
     * @param string   $association The to-many association path (e.g. "e.tags").
     * @param string   $property    The property to compare on the joined entity (e.g. "id", "uuid").
     * @param Operator $operator    Only {@see Operator::Equal} or {@see Operator::In}.
     * @param mixed    $value       The value (single value for Equal, list for In).
     */
    public function __construct(
        public string $association,
        public string $property,
        public Operator $operator,
        public mixed $value = null,
    ) {
    }
}
