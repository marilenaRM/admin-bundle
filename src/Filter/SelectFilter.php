<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CollectionComparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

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
        if ($this->isMultiple && \is_array($value)) {
            $values = \array_values(\array_filter($value, static fn ($v) => $v !== '' && $v !== null));
            if ($values === []) {
                return;
            }
            $query->where($this->buildExpression($values, Operator::In));

            return;
        }

        $query->where($this->buildExpression($value, Operator::Equal));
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

    private function buildExpression(mixed $value, Operator $operator): CollectionComparison|Comparison
    {
        $field = \sprintf('%s.%s', $this->getAlias(), $this->getField());

        if ($this->collectionRelationIdentifier !== null) {
            return new CollectionComparison($field, $this->collectionRelationIdentifier, $operator, $value);
        }

        return new Comparison($field, $operator, $value, association: $this->isRelation);
    }
}
