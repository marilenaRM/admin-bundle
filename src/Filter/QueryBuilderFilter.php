<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\Doctrine\LikePattern;

/**
 * An opt-in advanced filter whose accepted fields and operators are defined by the resource.
 */
final class QueryBuilderFilter extends AbstractFilter
{
    private const FIELD_TYPES = ['text', 'boolean', 'number', 'date', 'relation'];

    private const OPERATORS = [
        'text' => ['equals', 'not_equals', 'contains', 'not_contains', 'starts_with', 'ends_with', 'is_null', 'is_not_null'],
        'boolean' => ['is_true', 'is_false'],
        'number' => ['equals', 'not_equals', 'greater_than', 'greater_than_or_equal', 'less_than', 'less_than_or_equal', 'is_null', 'is_not_null'],
        'date' => ['equals', 'not_equals', 'greater_than', 'greater_than_or_equal', 'less_than', 'less_than_or_equal', 'is_null', 'is_not_null'],
        'relation' => ['equals', 'not_equals', 'is_null', 'is_not_null'],
    ];

    /**
     * @var array<string, array{
     *     name: string,
     *     label: string,
     *     type: 'text'|'boolean'|'number'|'date'|'relation',
     *     choiceLabel: string,
     *     maxResults: int,
     * }>
     */
    private array $fields = [];

    public function addTextField(string $field, ?string $label = null): self
    {
        return $this->addField($field, 'text', $label);
    }

    public function addBooleanField(string $field, ?string $label = null): self
    {
        return $this->addField($field, 'boolean', $label);
    }

    public function addNumberField(string $field, ?string $label = null): self
    {
        return $this->addField($field, 'number', $label);
    }

    public function addDateField(string $field, ?string $label = null): self
    {
        return $this->addField($field, 'date', $label);
    }

    public function addRelationField(
        string $field,
        ?string $label = null,
        string $choiceLabel = '__toString',
        int $maxResults = 100,
    ): self {
        if ($maxResults < 1) {
            throw new \InvalidArgumentException(sprintf('Max results must be a positive integer, %d given.', $maxResults));
        }
        if ($choiceLabel !== '__toString') {
            $this->assertIdentifier($choiceLabel, 'choice label');
        }

        return $this->addField($field, 'relation', $label, $choiceLabel, $maxResults);
    }

    public function getType(): string
    {
        return 'query_builder';
    }

    /**
     * @return list<array{
     *     name: string,
     *     label: string,
     *     type: 'text'|'boolean'|'number'|'date'|'relation',
     *     choiceLabel: string,
     *     maxResults: int,
     * }>
     */
    public function getFields(): array
    {
        return array_values($this->fields);
    }

    /** @return list<string> */
    public function getOperatorsFor(string $field): array
    {
        $definition = $this->fields[$field] ?? null;

        return $definition === null ? [] : self::OPERATORS[$definition['type']];
    }

    /**
     * @return array{combinator: 'and'|'or', rules: list<array{field: string, operator: string, value: mixed}>}
     */
    public function getDefaultValue(): array
    {
        $first = reset($this->fields);
        if ($first === false) {
            return ['combinator' => 'and', 'rules' => []];
        }

        return [
            'combinator' => 'and',
            'rules' => [[
                'field' => $first['name'],
                'operator' => self::OPERATORS[$first['type']][0],
                'value' => '',
            ]],
        ];
    }

    /**
     * @param DataQueryInterface $query Must be a DoctrineDataQuery instance.
     *
     * Breaking change (BKL-214): previously accepted a raw QueryBuilder; now
     * accepts DataQueryInterface. Internal callers receive a DoctrineDataQuery
     * and can call getQueryBuilder() to access the underlying builder.
     */
    public function apply(DataQueryInterface $query, mixed $value): void
    {
        assert($query instanceof DoctrineDataQuery);
        $qb = $query->getQueryBuilder();

        if (!\is_array($value) || !isset($value['rules']) || !\is_array($value['rules'])) {
            return;
        }

        $expressions = [];
        foreach (array_values($value['rules']) as $index => $rule) {
            $expression = $this->buildRule($qb, $rule, $index);
            if ($expression !== null) {
                $expressions[] = $expression;
            }
        }

        if ($expressions === []) {
            return;
        }

        $combinator = strtolower((string) ($value['combinator'] ?? 'and')) === 'or' ? ' OR ' : ' AND ';
        $qb->andWhere('(' . implode($combinator, $expressions) . ')');
    }

    public function isEmpty(mixed $value): bool
    {
        if (!\is_array($value) || !isset($value['rules']) || !\is_array($value['rules'])) {
            return true;
        }

        foreach ($value['rules'] as $rule) {
            if ($this->isRuleActive($rule)) {
                return false;
            }
        }

        return true;
    }

    private function addField(
        string $field,
        string $type,
        ?string $label,
        string $choiceLabel = '__toString',
        int $maxResults = 100,
    ): self {
        $this->assertIdentifier($field, 'field');
        if (!\in_array($type, self::FIELD_TYPES, true)) {
            throw new \InvalidArgumentException(sprintf('Unsupported query builder field type "%s".', $type));
        }

        $this->fields[$field] = [
            'name' => $field,
            'label' => $label ?? $this->humanize($field),
            'type' => $type,
            'choiceLabel' => $choiceLabel,
            'maxResults' => $maxResults,
        ];

        return $this;
    }

    private function buildRule(QueryBuilder $qb, mixed $rule, int $index): ?string
    {
        if (!$this->isRuleActive($rule)) {
            return null;
        }

        $fieldName = (string) $rule['field'];
        $operator = (string) $rule['operator'];
        $definition = $this->fields[$fieldName];
        $field = $definition['type'] === 'relation'
            ? sprintf('IDENTITY(%s.%s)', $this->getAlias(), $fieldName)
            : sprintf('%s.%s', $this->getAlias(), $fieldName);

        if ($operator === 'is_null') {
            return $field . ' IS NULL';
        }
        if ($operator === 'is_not_null') {
            return $field . ' IS NOT NULL';
        }
        if ($operator === 'is_true') {
            return $field . ' = true';
        }
        if ($operator === 'is_false') {
            return $field . ' = false';
        }

        $parameter = sprintf('qb_%s_%d', substr(hash('sha256', $this->getName()), 0, 8), $index);
        $rawValue = $rule['value'] ?? null;
        $comparison = match ($operator) {
            'equals' => '=',
            'not_equals' => '!=',
            'greater_than' => '>',
            'greater_than_or_equal' => '>=',
            'less_than' => '<',
            'less_than_or_equal' => '<=',
            default => null,
        };

        if ($comparison !== null) {
            $normalized = $this->normalizeValue($definition['type'], $rawValue);
            if ($normalized === null) {
                return null;
            }
            $type = $definition['type'] === 'number' ? Types::DECIMAL : null;
            $qb->setParameter($parameter, $normalized, $type);

            return sprintf('%s %s :%s', $field, $comparison, $parameter);
        }

        if (!\is_scalar($rawValue) || (string) $rawValue === '') {
            return null;
        }

        $pattern = match ($operator) {
            'contains', 'not_contains' => LikePattern::contains((string) $rawValue),
            'starts_with' => $this->escapeLike((string) $rawValue) . '%',
            'ends_with' => '%' . $this->escapeLike((string) $rawValue),
            default => null,
        };
        if ($pattern === null) {
            return null;
        }
        $qb->setParameter($parameter, $pattern);

        return sprintf(
            'LOWER(%s) %s LOWER(:%s)',
            $field,
            $operator === 'not_contains' ? 'NOT LIKE' : 'LIKE',
            $parameter,
        );
    }

    private function isRuleActive(mixed $rule): bool
    {
        if (!\is_array($rule) || !\is_scalar($rule['field'] ?? null) || !\is_scalar($rule['operator'] ?? null)) {
            return false;
        }

        $field = (string) $rule['field'];
        $operator = (string) $rule['operator'];
        $definition = $this->fields[$field] ?? null;
        if ($definition === null || !\in_array($operator, self::OPERATORS[$definition['type']], true)) {
            return false;
        }

        if (\in_array($operator, ['is_null', 'is_not_null', 'is_true', 'is_false'], true)) {
            return true;
        }

        $value = $rule['value'] ?? null;
        if (!\is_scalar($value) || (string) $value === '') {
            return false;
        }

        return match ($definition['type']) {
            'number' => is_numeric($value),
            'date' => $this->normalizeDate((string) $value) !== null,
            default => true,
        };
    }

    private function normalizeValue(string $type, mixed $value): string|\DateTimeImmutable|null
    {
        if (!\is_scalar($value) || (string) $value === '') {
            return null;
        }

        return match ($type) {
            'number' => is_numeric($value) ? (string) $value : null,
            'date' => $this->normalizeDate((string) $value),
            default => (string) $value,
        };
    }

    private function normalizeDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ? $date
            : null;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    private function assertIdentifier(string $value, string $kind): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $value) !== 1) {
            throw new \InvalidArgumentException(sprintf('Query builder %s "%s" must be a valid Doctrine identifier.', $kind, $value));
        }
    }

    private function humanize(string $value): string
    {
        return ucfirst((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $value));
    }
}
