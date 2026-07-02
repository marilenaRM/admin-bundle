<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\WidgetInterface;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationItemInterface;

abstract class AbstractDashboard
{
    /**
     * @return array<WidgetInterface|class-string<WidgetInterface>>
     */
    abstract public function configureWidgets(): array;

    /** @return NavigationItemInterface[] */
    public function configureNavigation(): array
    {
        return [];
    }

    public function getTitle(): string
    {
        return 'nav.dashboard';
    }

    public function getSubtitle(): string
    {
        return 'dashboard.subtitle';
    }

    /** @return DashboardFilter[] */
    public function configureFilters(): array
    {
        return [];
    }

    /**
     * Bundle capabilities this dashboard demonstrates.
     *
     * Each descriptor is an associative array:
     *   - key:   stable identifier for the feature
     *   - label: translatable label (translation key or literal text)
     *   - doc:   optional URL to the related documentation page
     *
     * Returning an empty list (the default) renders no showcase callout, so the
     * hook is fully backward compatible.
     *
     * @return list<array{key: string, label: string, doc?: string}>
     */
    public function getShowcasedFeatures(): array
    {
        return [];
    }

    final public function getDashboardAttribute(): ?AsDashboard
    {
        $reflection = new \ReflectionClass($this);
        $attributes = $reflection->getAttributes(AsDashboard::class);

        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    final public function getSlug(): string
    {
        return $this->getDashboardAttribute()?->slug ?? '';
    }

    final public function getLabel(): string
    {
        return $this->getDashboardAttribute()?->label ?? '';
    }

    final public function getIcon(): string
    {
        return $this->getDashboardAttribute()?->icon ?? 'heroicons:squares-2x2';
    }

    final public function getRequiredRole(): ?string
    {
        return $this->getDashboardAttribute()?->requiredRole;
    }

    final public function isDefault(): bool
    {
        return $this->getDashboardAttribute()?->default ?? false;
    }
}
