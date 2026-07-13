<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Criteria;

/**
 * A single field comparison against a value.
 *
 * Pure data. The value (when present) is meant to be bound as a parameter
 * by the provider — never inlined into a query string.
 */
final readonly class Comparison implements Expression
{
    /**
     * @param string    $field       Qualified field reference (e.g. "e.name", "rel_category.name").
     * @param Operator  $operator    The comparison operator.
     * @param mixed     $value       The value to compare against. For {@see Operator::Between} a
     *                               2-tuple [from, to]; for {@see Operator::In}/{@see Operator::NotIn}
     *                               a list; null for {@see Operator::IsNull}/{@see Operator::IsNotNull}.
     * @param bool      $association When true, the field is an association reference (a Doctrine
     *                               provider wraps it in IDENTITY(...)).
     * @param ValueType $valueType   Binding hint (Decimal to preserve numeric precision).
     */
    public function __construct(
        public string $field,
        public Operator $operator,
        public mixed $value = null,
        public bool $association = false,
        public ValueType $valueType = ValueType::Auto,
    ) {
    }
}
