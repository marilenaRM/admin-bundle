<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Page;

use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;

abstract class AbstractAdminPage
{
    abstract public function getTemplate(): string;

    /** @return array<string, mixed> */
    public function getContext(): array
    {
        return [];
    }

    final public function getRoute(): string
    {
        $route = $this->metadata()->route;
        if (!str_starts_with($route, '/') || '/' === $route || str_contains($route, '{')) {
            throw new \LogicException(sprintf(
                'Admin page route "%s" on "%s" must be a static path starting with "/" and cannot be "/".',
                $route,
                static::class,
            ));
        }

        return '/' . trim($route, '/');
    }

    final public function getRouteName(): string
    {
        return 'admin_page_' . str_replace('/', '_', trim($this->getRoute(), '/'));
    }

    final public function getTitle(): string
    {
        return $this->metadata()->title;
    }

    final public function getLabel(): string
    {
        return $this->metadata()->label ?: $this->getTitle();
    }

    final public function getIcon(): string
    {
        return $this->metadata()->icon;
    }

    final public function getOrder(): int
    {
        return $this->metadata()->order;
    }

    final public function getGroup(): string
    {
        return $this->metadata()->group;
    }

    final public function getRole(): ?string
    {
        return $this->metadata()->role;
    }

    private function metadata(): AsAdminPage
    {
        $attribute = (new \ReflectionClass($this))->getAttributes(AsAdminPage::class)[0] ?? null;

        return $attribute?->newInstance()
            ?? throw new \LogicException(sprintf('Admin page "%s" must have the #[AsAdminPage] attribute.', static::class));
    }
}
