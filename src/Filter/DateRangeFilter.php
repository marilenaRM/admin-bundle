<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

final class DateRangeFilter extends AbstractFilter
{
    public function getType(): string
    {
        return 'date_range';
    }

    public function apply(DataQueryInterface $query, mixed $value): void
    {
        if (!\is_array($value)) {
            return;
        }

        $fromRaw = isset($value['from']) && $value['from'] !== '' ? $value['from'] : null;
        $toRaw = isset($value['to']) && $value['to'] !== '' ? $value['to'] : null;

        try {
            $from = $fromRaw !== null ? new \DateTimeImmutable($fromRaw) : null;
        } catch (\Exception) {
            $from = null;
            $fromRaw = null;
        }
        try {
            $to = $toRaw !== null ? new \DateTimeImmutable($toRaw) : null;
        } catch (\Exception) {
            $to = null;
            $toRaw = null;
        }

        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
            [$fromRaw, $toRaw] = [$toRaw, $fromRaw];
        }

        if ($to !== null && $toRaw !== null && !str_contains($toRaw, ':')) {
            $to = new \DateTimeImmutable($toRaw . ' 23:59:59');
        }

        $field = sprintf('%s.%s', $this->getAlias(), $this->getField());

        if ($from !== null && $to !== null) {
            $query->where(new Comparison($field, Operator::Between, [$from, $to]));
        } elseif ($from !== null) {
            $query->where(new Comparison($field, Operator::GreaterThanOrEqual, $from));
        } elseif ($to !== null) {
            $query->where(new Comparison($field, Operator::LessThanOrEqual, $to));
        }
    }

    public function isEmpty(mixed $value): bool
    {
        if (!\is_array($value)) {
            return true;
        }

        $from = $value['from'] ?? '';
        $to = $value['to'] ?? '';

        return ($from === '' || $from === null) && ($to === '' || $to === null);
    }

    public function extractFromFilters(array $filters): mixed
    {
        return [
            'from' => $filters[$this->getName() . '_from'] ?? null,
            'to'   => $filters[$this->getName() . '_to'] ?? null,
        ];
    }
}
