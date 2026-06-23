<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

trait StackedColumnTrait
{
    private string $label = '';
    /** @var FieldInterface[] */
    private array $stackedFields = [];
    private bool $shownOnIndex = true;

    public function withLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @param FieldInterface[] $fields
     */
    public function withFields(array $fields): static
    {
        $this->stackedFields = $fields;
        return $this;
    }

    /** @return FieldInterface[] */
    public function getStackedFields(): array
    {
        return $this->stackedFields;
    }

    public function hideOnIndex(): static
    {
        $this->shownOnIndex = false;
        return $this;
    }

    public function isShownOnIndex(): bool
    {
        return $this->shownOnIndex;
    }
}
