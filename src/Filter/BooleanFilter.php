<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;

final class BooleanFilter extends AbstractFilter
{
    public function getType(): string
    {
        return 'boolean';
    }

    public function apply(DataQueryInterface $query, mixed $value): void
    {
        assert($query instanceof DoctrineDataQuery);
        $qb = $query->getQueryBuilder();
        $param = 'filter_' . $this->getName();
        $qb
            ->andWhere(sprintf('%s.%s = :%s', $this->getAlias(), $this->getField(), $param))
            ->setParameter($param, self::parseBooleanValue($value));
    }
}
