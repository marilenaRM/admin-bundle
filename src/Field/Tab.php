<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class Tab
{
    /** @param FieldOrSectionInterface[] $fields */
    private function __construct(
        private readonly string $label,
        private readonly array $fields = [],
    ) {}

    /** @param FieldOrSectionInterface[] $fields */
    public static function make(string $label, array $fields = []): self
    {
        return new self($label, $fields);
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /** @return FieldOrSectionInterface[] */
    public function getFields(): array
    {
        return $this->fields;
    }
}
