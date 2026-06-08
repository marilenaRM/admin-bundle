<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\ORM\QueryBuilder;

final class BooleanFilter extends AbstractFilter
{
    public function getType(): string
    {
        return 'boolean';
    }

    public function apply(QueryBuilder $qb, mixed $value): void
    {
        $param = 'filter_' . $this->getName();
        $qb
            ->andWhere(sprintf('%s.%s = :%s', $this->getAlias(), $this->getField(), $param))
            ->setParameter($param, in_array($value, ['1', true, 1], true));
    }
}
