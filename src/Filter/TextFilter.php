<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;

final class TextFilter extends AbstractFilter
{
    public function apply(DataQueryInterface $query, mixed $value): void
    {
        assert($query instanceof DoctrineDataQuery);
        $qb = $query->getQueryBuilder();
        $param = 'filter_' . $this->getName();
        $qb
            ->andWhere(sprintf('LOWER(%s.%s) LIKE LOWER(:%s)', $this->getAlias(), $this->getField(), $param))
            ->setParameter($param, LikePattern::contains((string) $value));
    }
}
