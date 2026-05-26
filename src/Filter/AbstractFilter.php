<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

abstract class AbstractFilter implements FilterInterface
{
    private string $label = '';

    final public function __construct(private readonly string $name) {}

    public static function new(string $name): static
    {
        return new static($name);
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
        return $value === null || $value === '' || $value === [];
    }
}
