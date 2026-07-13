<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\DataProvider\Criteria;

/**
 * A group of expressions joined by a single {@see Combinator}.
 *
 * Translated as one parenthesized group. An empty list must translate to
 * nothing (callers should avoid producing an empty composite altogether).
 */
final readonly class CompositeExpression implements Expression
{
    /**
     * @param Combinator      $combinator  How the children are joined (AND/OR).
     * @param list<Expression> $expressions The child expressions.
     */
    public function __construct(
        public Combinator $combinator,
        public array $expressions,
    ) {
    }
}
