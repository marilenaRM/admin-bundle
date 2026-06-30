<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Navigation;

use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;

final class NavigationDashboard implements NavigationItemInterface
{
    /** @var string|\Symfony\Component\ExpressionLanguage\Expression|null */
    private string|object|null $permission = null;

    /**
     * @param class-string<AbstractDashboard> $dashboardClass
     */
    private function __construct(
        private readonly string $dashboardClass,
        private readonly ?string $label = null,
    ) {}

    /**
     * @param class-string<AbstractDashboard> $dashboardClass
     */
    public static function make(string $dashboardClass, ?string $label = null): self
    {
        return new self($dashboardClass, $label);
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

    /**
     * @return class-string<AbstractDashboard>
     */
    public function getDashboardClass(): string
    {
        return $this->dashboardClass;
    }

    public function getCustomLabel(): ?string
    {
        return $this->label;
    }
}
