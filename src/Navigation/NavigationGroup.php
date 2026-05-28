<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Navigation;

final class NavigationGroup implements NavigationItemInterface
{
    private string $icon = '';
    /** @var class-string[] */
    private array $resourceClasses = [];

    private function __construct(private readonly string $label) {}

    public static function make(string $label): self
    {
        return new self($label);
    }

    public function setIcon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param class-string $resourceClass */
    public function add(string $resourceClass): self
    {
        $this->resourceClasses[] = $resourceClass;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    /** @return class-string[] */
    public function getResourceClasses(): array
    {
        return $this->resourceClasses;
    }
}
