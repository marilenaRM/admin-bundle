<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

final class BooleanFilter extends AbstractFilter
{
    public function getType(): string
    {
        return 'boolean';
    }

    public function apply(DataQueryInterface $query, mixed $value): void
    {
        $query->where(new Comparison(
            sprintf('%s.%s', $this->getAlias(), $this->getField()),
            Operator::Equal,
            self::parseBooleanValue($value),
        ));
    }
}
