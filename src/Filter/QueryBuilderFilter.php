<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Combinator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\CompositeExpression;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\ValueType;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;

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
     * Builds a neutral {@see CompositeExpression} from the active rules and adds it
     * to the query. Invalid field/operator/value combinations are skipped identically
     * to {@see self::isRuleActive()}.
     */
    public function apply(DataQueryInterface $query, mixed $value): void
    {
        if (!\is_array($value) || !isset($value['rules']) || !\is_array($value['rules'])) {
            return;
        }

        $expressions = [];
        foreach (array_values($value['rules']) as $rule) {
            $expression = $this->buildRule($rule);
            if ($expression !== null) {
                $expressions[] = $expression;
            }
        }

        if ($expressions === []) {
            return;
        }

        $combinator = strtolower((string) ($value['combinator'] ?? 'and')) === 'or' ? Combinator::Or : Combinator::And;
        $query->where(new CompositeExpression($combinator, $expressions));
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

    private function buildRule(mixed $rule): ?Comparison
    {
        if (!$this->isRuleActive($rule)) {
            return null;
        }

        $fieldName = (string) $rule['field'];
        $operator = (string) $rule['operator'];
        $definition = $this->fields[$fieldName];
        $isRelation = $definition['type'] === 'relation';
        $field = sprintf('%s.%s', $this->getAlias(), $fieldName);

        if ($operator === 'is_null') {
            return new Comparison($field, Operator::IsNull, association: $isRelation);
        }
        if ($operator === 'is_not_null') {
            return new Comparison($field, Operator::IsNotNull, association: $isRelation);
        }
        if ($operator === 'is_true') {
            return new Comparison($field, Operator::Equal, true, association: $isRelation);
        }
        if ($operator === 'is_false') {
            return new Comparison($field, Operator::Equal, false, association: $isRelation);
        }

        $rawValue = $rule['value'] ?? null;
        $comparisonOperator = match ($operator) {
            'equals' => Operator::Equal,
            'not_equals' => Operator::NotEqual,
            'greater_than' => Operator::GreaterThan,
            'greater_than_or_equal' => Operator::GreaterThanOrEqual,
            'less_than' => Operator::LessThan,
            'less_than_or_equal' => Operator::LessThanOrEqual,
            default => null,
        };

        if ($comparisonOperator !== null) {
            $normalized = $this->normalizeValue($definition['type'], $rawValue);
            if ($normalized === null) {
                return null;
            }
            $valueType = $definition['type'] === 'number' ? ValueType::Decimal : ValueType::Auto;

            return new Comparison($field, $comparisonOperator, $normalized, association: $isRelation, valueType: $valueType);
        }

        if (!\is_scalar($rawValue) || (string) $rawValue === '') {
            return null;
        }

        $likeOperator = match ($operator) {
            'contains' => Operator::Contains,
            'not_contains' => Operator::NotContains,
            'starts_with' => Operator::StartsWith,
            'ends_with' => Operator::EndsWith,
            default => null,
        };
        if ($likeOperator === null) {
            return null;
        }

        return new Comparison($field, $likeOperator, (string) $rawValue, association: $isRelation);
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
