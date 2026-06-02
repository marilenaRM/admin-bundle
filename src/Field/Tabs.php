<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class Tabs implements FieldOrSectionInterface
{
    /** @var Tab[] */
    private array $tabs = [];

    private function __construct() {}

    public static function make(): self
    {
        return new self();
    }

    /** @param FieldInterface[] $fields */
    public function tab(string $label, array $fields = []): self
    {
        $this->tabs[] = Tab::make($label, $fields);

        return $this;
    }

    /** @return Tab[] */
    public function getTabs(): array
    {
        return $this->tabs;
    }
}
