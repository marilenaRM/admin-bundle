<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;

final class TextFilter extends AbstractFilter
{
    public function apply(QueryBuilder $qb, mixed $value): void
    {
        $param = 'filter_' . $this->getName();
        $qb
            ->andWhere(sprintf('LOWER(%s.%s) LIKE LOWER(:%s)', $this->getAlias(), $this->getField(), $param))
            ->setParameter($param, LikePattern::contains((string) $value));
    }
}
