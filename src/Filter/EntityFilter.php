<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\ORM\QueryBuilder;

final class EntityFilter extends AbstractFilter
{
    private string $choiceLabel = '__toString';

    public function setChoiceLabel(string $choiceLabel): static
    {
        $this->choiceLabel = $choiceLabel;

        return $this;
    }

    public function getChoiceLabel(): string
    {
        return $this->choiceLabel;
    }

    public function getType(): string
    {
        return 'entity';
    }

    public function apply(QueryBuilder $qb, mixed $value): void
    {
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
