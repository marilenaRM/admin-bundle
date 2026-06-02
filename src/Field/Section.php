<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class Section implements FieldOrSectionInterface
{
    private ?string $description = null;
    private bool $collapsible = false;
    private int $columns = 1;
    /** @var FieldInterface[] */
    private array $fields = [];

    private function __construct(private readonly string $title) {}

    public static function make(string $title): self
    {
        return new self($title);
    }

    public function description(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function collapsible(bool $collapsible = true): self
    {
        $this->collapsible = $collapsible;

        return $this;
    }

    public function columns(int $n): self
    {
        $this->columns = max(1, $n);

        return $this;
    }

    /**
     * @param FieldInterface[] $fields
     */
    public function fields(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isCollapsible(): bool
    {
        return $this->collapsible;
    }

    public function getColumns(): int
    {
        return $this->columns;
    }

    /**
     * @return FieldInterface[]
     */
    public function getFields(): array
    {
        return $this->fields;
    }
}
