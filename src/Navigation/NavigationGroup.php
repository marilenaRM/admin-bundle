<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Navigation;

final class NavigationGroup implements NavigationItemInterface
{
    private string $icon = '';
    /** @var class-string[] */
    private array $resourceClasses = [];
    /** @var string|\Symfony\Component\ExpressionLanguage\Expression|null */
    private string|object|null $permission = null;
    private bool $collapsible = false;
    private bool $openByDefault = true;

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

    /**
     * @param string|\Symfony\Component\ExpressionLanguage\Expression $permission
     */
    public function setPermission(string|object $permission): self
    {
        $this->permission = $permission;

        return $this;
    }

    /**
     * @return string|\Symfony\Component\ExpressionLanguage\Expression|null
     */
    public function getPermission(): string|object|null
    {
        return $this->permission;
    }

    /** @return class-string[] */
    public function getResourceClasses(): array
    {
        return $this->resourceClasses;
    }

    public function collapsible(bool $openByDefault = true): self
    {
        $this->collapsible = true;
        $this->openByDefault = $openByDefault;

        return $this;
    }

    public function isCollapsible(): bool
    {
        return $this->collapsible;
    }

    public function isOpenByDefault(): bool
    {
        return $this->openByDefault;
    }
}
