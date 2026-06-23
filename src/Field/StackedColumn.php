<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class StackedColumn implements StackedColumnInterface
{
    use StackedColumnTrait;

    private function __construct(private readonly string $name) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function getName(): string
    {
        return $this->name;
    }
}
