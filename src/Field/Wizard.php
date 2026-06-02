<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class Wizard implements FieldOrSectionInterface
{
    /** @var Step[] */
    private array $steps = [];

    private function __construct() {}

    public static function make(): self
    {
        return new self();
    }

    /** @param FieldInterface[] $fields */
    public function step(string $label, array $fields = []): self
    {
        $this->steps[] = Step::make($label, $fields);

        return $this;
    }

    /** @return Step[] */
    public function getSteps(): array
    {
        return $this->steps;
    }
}
