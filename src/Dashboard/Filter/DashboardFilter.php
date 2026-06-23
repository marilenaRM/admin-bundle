<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Filter;

final class DashboardFilter
{
    private function __construct(
        private string $name,
        private string $label = '',
        private string $type = 'date',
        private array|\Closure|string $options = [],
        private string $placeholder = '',
    ) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    /**
     * @deprecated since LumineAdminBundle 1.x, use make() instead.
     */
    public static function new(string $name): self
    {
        trigger_error(sprintf('Calling %s::new() is deprecated, use %s::make() instead.', self::class, self::class), \E_USER_DEPRECATED);

        return self::make($name);
    }

    public function withLabel(string $label): self
    {
        $clone = clone $this;
        $clone->label = $label;

        return $clone;
    }

    public function withType(string $type): self
    {
        $clone = clone $this;
        $clone->type = $type;

        return $clone;
    }

    /**
     * @param array<int|string, string>|\Closure|class-string<\BackedEnum> $options
     */
    public function withOptions(array|\Closure|string $options): self
    {
        $clone = clone $this;
        $clone->options = $options;

        return $clone;
    }

    public function withPlaceholder(string $placeholder): self
    {
        $clone = clone $this;
        $clone->placeholder = $placeholder;

        return $clone;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return array<int|string, string>|\Closure|class-string<\BackedEnum>
     */
    public function getOptions(): array|\Closure|string
    {
        return $this->options;
    }

    public function getPlaceholder(): string
    {
        return $this->placeholder;
    }
}
