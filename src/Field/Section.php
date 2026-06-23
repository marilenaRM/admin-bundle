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

    public function withDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function withCollapsible(bool $collapsible = true): self
    {
        $this->collapsible = $collapsible;

        return $this;
    }

    public function withColumns(int $n): self
    {
        $this->columns = max(1, $n);

        return $this;
    }

    /**
     * @param FieldInterface[] $fields
     */
    public function withFields(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    /** @deprecated Use withDescription() instead */
    public function description(string $description): self
    {
        trigger_error(sprintf('"%s::description()" is deprecated, use "withDescription()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withDescription($description);
    }

    /** @deprecated Use withCollapsible() instead */
    public function collapsible(bool $collapsible = true): self
    {
        trigger_error(sprintf('"%s::collapsible()" is deprecated, use "withCollapsible()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withCollapsible($collapsible);
    }

    /** @deprecated Use withColumns() instead */
    public function columns(int $n): self
    {
        trigger_error(sprintf('"%s::columns()" is deprecated, use "withColumns()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withColumns($n);
    }

    /**
     * @param FieldInterface[] $fields
     * @deprecated Use withFields() instead
     */
    public function fields(array $fields): self
    {
        trigger_error(sprintf('"%s::fields()" is deprecated, use "withFields()" instead.', static::class), \E_USER_DEPRECATED);

        return $this->withFields($fields);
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
