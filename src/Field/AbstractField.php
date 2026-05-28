<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bundle\SecurityBundle\Security;

abstract class AbstractField implements FieldInterface
{
    protected ?string $label = null;
    protected bool $sortable = false;
    protected bool $searchable = false;
    /** @var LayoutTag[] */
    private array $layoutTags = [];
    private ?\Closure $hideWhenCondition = null;
    private ?\Closure $readOnlyWhenCondition = null;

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

    public function hideOnIndex(): static
    {
        $this->layoutTags[] = LayoutTag::HIDE_ON_INDEX;
        return $this;
    }

    public function hideOnForm(): static
    {
        $this->layoutTags[] = LayoutTag::HIDE_ON_FORM;
        return $this;
    }

    public function onlyOnDetail(): static
    {
        $this->layoutTags[] = LayoutTag::ONLY_ON_DETAIL;
        return $this;
    }

    public function hideWhen(\Closure $condition): static
    {
        $this->hideWhenCondition = $condition;
        return $this;
    }

    public function readOnlyWhen(\Closure $condition): static
    {
        $this->readOnlyWhenCondition = $condition;
        return $this;
    }

    public function isHidden(Security $security): bool
    {
        return $this->hideWhenCondition !== null && ($this->hideWhenCondition)($security);
    }

    public function isReadOnly(Security $security): bool
    {
        return $this->readOnlyWhenCondition !== null && ($this->readOnlyWhenCondition)($security);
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

    public function isShownOnIndex(): bool
    {
        return !in_array(LayoutTag::HIDE_ON_INDEX, $this->layoutTags, true)
            && !in_array(LayoutTag::ONLY_ON_DETAIL, $this->layoutTags, true);
    }

    public function isShownOnForm(): bool
    {
        return !in_array(LayoutTag::HIDE_ON_FORM, $this->layoutTags, true)
            && !in_array(LayoutTag::ONLY_ON_DETAIL, $this->layoutTags, true);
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
