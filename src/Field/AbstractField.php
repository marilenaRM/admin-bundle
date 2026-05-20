<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Field;

abstract class AbstractField implements FieldInterface
{
    protected ?string $label = null;
    protected bool $sortable = false;
    protected bool $searchable = false;
    protected bool $visibleInList = true;
    protected bool $visibleInForm = true;

    final public function __construct(protected readonly string $name) {}

    public static function new(string $name): static
    {
        return new static($name);
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    public function setSortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;
        return $this;
    }

    public function setSearchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;
        return $this;
    }

    public function hideInList(): static
    {
        $this->visibleInList = false;
        return $this;
    }

    public function hideInForm(): static
    {
        $this->visibleInForm = false;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->generateLabel();
    }

    public function isSortable(): bool
    {
        return $this->sortable;
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function isVisibleInList(): bool
    {
        return $this->visibleInList;
    }

    public function isVisibleInForm(): bool
    {
        return $this->visibleInForm;
    }

    public function getFormOptions(): array
    {
        return ['label' => $this->getLabel(), 'required' => false];
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES);
    }

    private function generateLabel(): string
    {
        $words = preg_split('/(?=[A-Z])/', $this->name);
        return ucfirst(implode(' ', array_filter($words)));
    }
}
