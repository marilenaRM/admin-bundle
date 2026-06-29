<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\DBAL\Types\Types;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;

final class NumberRangeFilter extends AbstractFilter
{
    private ?float $min = null;
    private ?float $max = null;

    public function withMin(float $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function withMax(float $max): static
    {
        $this->max = $max;

        return $this;
    }

    /** @deprecated Use withMin() instead */
    public function setMin(float $min): static
    {
        trigger_error(sprintf('"%s::setMin()" is deprecated, use "withMin()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withMin($min);
    }

    /** @deprecated Use withMax() instead */
    public function setMax(float $max): static
    {
        trigger_error(sprintf('"%s::setMax()" is deprecated, use "withMax()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withMax($max);
    }

    public function getMin(): ?float
    {
        return $this->min;
    }

    public function getMax(): ?float
    {
        return $this->max;
    }

    public function getType(): string
    {
        return 'number_range';
    }

    public function apply(DataQueryInterface $query, mixed $value): void
    {
        assert($query instanceof DoctrineDataQuery);
        $qb = $query->getQueryBuilder();

        if (!\is_array($value)) {
            return;
        }

        $minRaw = isset($value['min']) && $value['min'] !== '' ? $value['min'] : null;
        $maxRaw = isset($value['max']) && $value['max'] !== '' ? $value['max'] : null;

        $min = $this->normalizeBound($minRaw);
        $max = $this->normalizeBound($maxRaw);

        $field = \sprintf('%s.%s', $this->getAlias(), $this->getField());
        $name = $this->getName();

        if ($min !== null && $max !== null) {
            if ((float) $min > (float) $max) {
                [$min, $max] = [$max, $min];
            }
            $qb
                ->andWhere(\sprintf('%s BETWEEN :filter_%s_min AND :filter_%s_max', $field, $name, $name))
                ->setParameter('filter_' . $name . '_min', $min, Types::DECIMAL)
                ->setParameter('filter_' . $name . '_max', $max, Types::DECIMAL);
        } elseif ($min !== null) {
            $qb
                ->andWhere(\sprintf('%s >= :filter_%s_min', $field, $name))
                ->setParameter('filter_' . $name . '_min', $min, Types::DECIMAL);
        } elseif ($max !== null) {
            $qb
                ->andWhere(\sprintf('%s <= :filter_%s_max', $field, $name))
                ->setParameter('filter_' . $name . '_max', $max, Types::DECIMAL);
        }
    }

    public function isEmpty(mixed $value): bool
    {
        if (!\is_array($value)) {
            return true;
        }

        $min = $value['min'] ?? '';
        $max = $value['max'] ?? '';

        return ($min === '' || $min === null) && ($max === '' || $max === null);
    }

    public function extractFromFilters(array $filters): mixed
    {
        return [
            'min' => $filters[$this->getName() . '_min'] ?? null,
            'max' => $filters[$this->getName() . '_max'] ?? null,
        ];
    }

    private function normalizeBound(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = (float) $raw;
        if ($this->min !== null && $value < $this->min) {
            $value = $this->min;
        }
        if ($this->max !== null && $value > $this->max) {
            $value = $this->max;
        }

        return $this->formatDecimal($value);
    }

    private function formatDecimal(float $value): string
    {
        $formatted = rtrim(rtrim(sprintf('%.12F', $value), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }
}
