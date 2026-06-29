<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;

final class SelectFilter extends AbstractFilter
{
    /** @var array<int|string, string>|\Closure|class-string<\BackedEnum> */
    private array|\Closure|string $rawOptions = [];

    private bool $isMultiple = false;
    private bool $isRelation = false;
    private ?string $collectionRelationIdentifier = null;

    /**
     * @param array<int|string, string>|\Closure|class-string<\BackedEnum> $options
     */
    public function options(array|\Closure|string $options): static
    {
        $this->rawOptions = $options;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->isMultiple = $multiple;

        return $this;
    }

    public function asRelation(bool $relation = true): static
    {
        $this->isRelation = $relation;
        if (!$relation) {
            $this->collectionRelationIdentifier = null;
        }

        return $this;
    }

    public function asCollectionRelation(string $identifier = 'id'): static
    {
        $this->isRelation = true;
        $this->collectionRelationIdentifier = $identifier;

        return $this;
    }

    /** @return array<int|string, string>|\Closure|class-string<\BackedEnum> */
    public function getRawOptions(): array|\Closure|string
    {
        return $this->rawOptions;
    }

    public function isMultiple(): bool
    {
        return $this->isMultiple;
    }

    public function getType(): string
    {
        return 'select';
    }

    public function apply(DataQueryInterface $query, mixed $value): void
    {
        assert($query instanceof DoctrineDataQuery);
        $qb = $query->getQueryBuilder();
        $param = 'filter_' . $this->getName();
        $field = $this->getFilterFieldExpression($qb);

        if ($this->isMultiple && \is_array($value)) {
            $values = \array_values(\array_filter($value, static fn ($v) => $v !== '' && $v !== null));
            if ($values === []) {
                return;
            }
            $qb
                ->andWhere(\sprintf('%s IN (:%s)', $field, $param))
                ->setParameter($param, $values);
        } else {
            $qb
                ->andWhere(\sprintf('%s = :%s', $field, $param))
                ->setParameter($param, $value);
        }
    }

    public function isEmpty(mixed $value): bool
    {
        if ($this->isMultiple) {
            if (!\is_array($value)) {
                return true;
            }
            $nonEmpty = \array_filter($value, static fn ($v) => $v !== '' && $v !== null);

            return $nonEmpty === [];
        }

        return parent::isEmpty($value);
    }

    private function joinCollectionRelation(QueryBuilder $qb): string
    {
        $joinAlias = \sprintf('%s_%s_filter', $this->getAlias(), $this->getName());
        $qb->innerJoin(\sprintf('%s.%s', $this->getAlias(), $this->getField()), $joinAlias);
        $qb->distinct();

        return $joinAlias;
    }

    private function getFilterFieldExpression(QueryBuilder $qb): string
    {
        if ($this->collectionRelationIdentifier !== null) {
            return $this->joinCollectionRelation($qb) . '.' . $this->collectionRelationIdentifier;
        }

        if ($this->isRelation) {
            return \sprintf('IDENTITY(%s.%s)', $this->getAlias(), $this->getField());
        }

        return \sprintf('%s.%s', $this->getAlias(), $this->getField());
    }
}
