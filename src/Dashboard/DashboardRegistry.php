<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard;

final class DashboardRegistry
{
    /** @var list<AbstractDashboard> */
    private readonly array $dashboards;

    public function __construct(iterable $dashboards)
    {
        $all = [];
        $slugs = [];

        foreach ($dashboards as $dashboard) {
            $slug = $dashboard->getSlug();

            if ($slug !== '' && isset($slugs[$slug])) {
                throw new \LogicException(sprintf(
                    'Duplicate dashboard slug "%s": declared by "%s" and "%s". Each dashboard must have a unique slug.',
                    $slug,
                    $slugs[$slug],
                    $dashboard::class,
                ));
            }

            if ($slug !== '') {
                $slugs[$slug] = $dashboard::class;
            }

            $all[] = $dashboard;
        }

        $this->dashboards = $all;
    }

    /**
     * Returns the default dashboard (first with default:true, or the first registered one).
     * Returns null when no dashboard is registered.
     */
    public function get(): ?AbstractDashboard
    {
        if ($this->dashboards === []) {
            return null;
        }

        foreach ($this->dashboards as $dashboard) {
            if ($dashboard->isDefault()) {
                return $dashboard;
            }
        }

        return $this->dashboards[0];
    }

    /**
     * Returns the dashboard matching the given FQCN, or null if not found.
     *
     * @param class-string $class
     */
    public function getByClass(string $class): ?AbstractDashboard
    {
        foreach ($this->dashboards as $dashboard) {
            if ($dashboard::class === $class) {
                return $dashboard;
            }
        }

        return null;
    }

    /**
     * Returns the dashboard matching the given slug, or null if not found.
     */
    public function getBySlug(string $slug): ?AbstractDashboard
    {
        foreach ($this->dashboards as $dashboard) {
            if ($dashboard->getSlug() === $slug) {
                return $dashboard;
            }
        }

        return null;
    }

    /**
     * @return list<AbstractDashboard>
     */
    public function all(): array
    {
        return $this->dashboards;
    }

    public function count(): int
    {
        return \count($this->dashboards);
    }
}
