<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\ORM\QueryBuilder;

final class TextFilter extends AbstractFilter
{
    private string $alias = 'e';

    public function setAlias(string $alias): static
    {
        $this->alias = $alias;

        return $this;
    }

    public function apply(QueryBuilder $qb, mixed $value): void
    {
        $param = 'filter_' . $this->getName();
        $qb
            ->andWhere(sprintf('%s.%s LIKE :%s', $this->alias, $this->getName(), $param))
            ->setParameter($param, '%' . $value . '%');
    }
}
