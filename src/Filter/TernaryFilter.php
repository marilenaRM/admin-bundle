<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;

final class TernaryFilter extends AbstractFilter
{
    private string $trueLabel = 'filter.yes';
    private string $falseLabel = 'filter.no';
    private string $nullLabel = 'filter.any';

    public function getType(): string
    {
        return 'ternary';
    }

    public function withTrueLabel(string $label): static
    {
        $clone = clone $this;
        $clone->trueLabel = $label;

        return $clone;
    }

    public function withFalseLabel(string $label): static
    {
        $clone = clone $this;
        $clone->falseLabel = $label;

        return $clone;
    }

    public function withNullLabel(string $label): static
    {
        $clone = clone $this;
        $clone->nullLabel = $label;

        return $clone;
    }

    public function getTrueLabel(): string
    {
        return $this->trueLabel;
    }

    public function getFalseLabel(): string
    {
        return $this->falseLabel;
    }

    public function getNullLabel(): string
    {
        return $this->nullLabel;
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
