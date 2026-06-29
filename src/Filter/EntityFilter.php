<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;

final class EntityFilter extends AbstractFilter
{
    private string $choiceLabel = '__toString';

    private int $maxResults = 100;

    public function setChoiceLabel(string $choiceLabel): static
    {
        $this->choiceLabel = $choiceLabel;

        return $this;
    }

    public function getChoiceLabel(): string
    {
        return $this->choiceLabel;
    }

    public function setMaxResults(int $max): static
    {
        if ($max < 1) {
            throw new \InvalidArgumentException(sprintf('Max results must be a positive integer, %d given.', $max));
        }

        $this->maxResults = $max;

        return $this;
    }

    public function getMaxResults(): int
    {
        return $this->maxResults;
    }

    public function getType(): string
    {
        return 'entity';
    }

    public function apply(DataQueryInterface $query, mixed $value): void
    {
        assert($query instanceof DoctrineDataQuery);
        $qb = $query->getQueryBuilder();
        $param = 'filter_' . $this->getName();
        $qb
            ->andWhere(sprintf('IDENTITY(%s.%s) = :%s', $this->getAlias(), $this->getField(), $param))
            ->setParameter($param, $value);
    }

    public function isEmpty(mixed $value): bool
    {
        return parent::isEmpty($value) || $value === 0 || $value === '0';
    }
}
