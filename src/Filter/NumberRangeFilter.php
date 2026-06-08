<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;

final class NumberRangeFilter extends AbstractFilter
{
    public function getType(): string
    {
        return 'number_range';
    }

    public function apply(QueryBuilder $qb, mixed $value): void
    {
        if (!\is_array($value)) {
            return;
        }

        $minRaw = isset($value['min']) && $value['min'] !== '' ? $value['min'] : null;
        $maxRaw = isset($value['max']) && $value['max'] !== '' ? $value['max'] : null;

        $min = $minRaw !== null ? (string) $minRaw : null;
        $max = $maxRaw !== null ? (string) $maxRaw : null;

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
}
