<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Table;

final class TableGroup
{
    private ?string $label = null;

    private function __construct(private readonly string $field) {}

    public static function make(string $field): self
    {
        return new self($field);
    }

    public function withLabel(string $label): static
    {
        $clone = clone $this;
        $clone->label = $label;

        return $clone;
    }

    public function getField(): string
    {
        return $this->field;
    }

    public function getLabel(): string
    {
        if ($this->label !== null) {
            return $this->label;
        }

        $words = preg_split('/(?=[A-Z])/', $this->field);

        return ucfirst(implode(' ', array_filter((array) $words)));
    }
}
