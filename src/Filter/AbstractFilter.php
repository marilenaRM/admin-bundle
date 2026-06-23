<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

abstract class AbstractFilter implements FilterInterface
{
    private string $label = '';
    private string $alias = 'e';
    private ?string $field = null;

    final public function __construct(private readonly string $name) {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    /**
     * @deprecated since LumineAdminBundle 1.x, use make() instead.
     */
    public static function new(string $name): static
    {
        trigger_error(sprintf('Calling %s::new() is deprecated, use %s::make() instead.', static::class, static::class), \E_USER_DEPRECATED);

        return static::make($name);
    }

    public function setAlias(string $alias): static
    {
        $this->alias = $alias;

        return $this;
    }

    public function withAlias(string $alias): static
    {
        $clone = clone $this;
        $clone->alias = $alias;

        return $clone;
    }

    public function getAlias(): string
    {
        return $this->alias;
    }

    public function withField(string $field): static
    {
        $clone = clone $this;
        $clone->field = $field;

        return $clone;
    }

    public function getField(): string
    {
        return $this->field ?? $this->name;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return 'text';
    }

    public function getLabel(): string
    {
        if ($this->label !== '') {
            return $this->label;
        }

        $words = preg_split('/(?=[A-Z])/', $this->name);

        return ucfirst(implode(' ', array_filter((array) $words)));
    }

    public function isEmpty(mixed $value): bool
    {
        if (is_array($value)) {
            return array_filter($value, static fn ($v) => $v !== null && $v !== '') === [];
        }

        return $value === null || $value === '';
    }

    /**
     * Converts any boolean-like value ('true', 'on', '1', 1, true, 'false', 'off', '0', 0, false)
     * to a native PHP bool. Covers HTML checkbox query-string values.
     */
    protected static function parseBooleanValue(mixed $value): bool
    {
        return filter_var($value, \FILTER_VALIDATE_BOOLEAN);
    }

    public function extractFromFilters(array $filters): mixed
    {
        return $filters[$this->getName()] ?? null;
    }
}
