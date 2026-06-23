<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

final class BuilderBlockDefinition
{
    private string $name;
    private string $label;
    /** @var class-string */
    private string $formType;
    /** @var array<string, mixed> */
    private array $formOptions = [];
    private ?string $icon = null;

    private function __construct() {}

    /** @param class-string $formType */
    public static function make(string $name, string $label, string $formType): static
    {
        $def = new static();
        $def->name = $name;
        $def->label = $label;
        $def->formType = $formType;
        return $def;
    }

    /** @param array<string, mixed> $options */
    public function withFormOptions(array $options): static
    {
        $clone = clone $this;
        $clone->formOptions = $options;
        return $clone;
    }

    public function withIcon(string $icon): static
    {
        $clone = clone $this;
        $clone->icon = $icon;
        return $clone;
    }

    public function getName(): string { return $this->name; }
    public function getLabel(): string { return $this->label; }
    /** @return class-string */
    public function getFormType(): string { return $this->formType; }
    /** @return array<string, mixed> */
    public function getFormOptions(): array { return $this->formOptions; }
    public function getIcon(): ?string { return $this->icon; }
}
