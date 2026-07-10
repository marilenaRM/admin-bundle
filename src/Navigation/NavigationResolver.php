<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Navigation;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Security\AdminAuthorizationSubject;
use Sensiolabs\LumineAdminBundle\Security\AdminPermission;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Lazy;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Lazy]
final class NavigationResolver
{
    private ?array $cache = null;

    public function __construct(
        private readonly DashboardRegistry $dashboardRegistry,
        private readonly ResourceRegistry $registry,
        private readonly ?EntityManagerInterface $em,
        private readonly AdminPageRegistry $pageRegistry,
        private readonly Security $security,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    /** @return list<array<string, mixed>> */
    public function resolve(): array
    {
        return $this->cache ??= $this->computeNavigation();
    }

    /**
     * Resolves DashboardFilter options into plain arrays for Twig rendering.
     * BackedEnum class-strings are expanded to [value => label] maps.
     *
     * @param DashboardFilter[] $filterDefinitions
     * @return array<string, array<string, string>>
     */
    public function resolveFilterOptions(array $filterDefinitions): array
    {
        $resolved = [];
        foreach ($filterDefinitions as $filter) {
            $options = $filter->getOptions();
            if (is_string($options) && enum_exists($options)) {
                /** @var class-string<\BackedEnum> $options */
                $map = [];
                foreach ($options::cases() as $case) {
                    $map[$case->value] = method_exists($case, 'label') ? $case->label() : $case->name;
                }
                $resolved[$filter->getName()] = $map;
            } elseif ($options instanceof \Closure) {
                // Closure-based options receive the EntityManager to query choices;
                // without doctrine/orm (BKL-264) there are no such options.
                $result = $this->em !== null ? $options($this->em) : [];
                $resolved[$filter->getName()] = is_array($result) ? $result : [];
            } elseif (is_array($options)) {
                $resolved[$filter->getName()] = $options;
            } else {
                $resolved[$filter->getName()] = [];
            }
        }

        return $resolved;
    }

    /** @return list<array<string, mixed>> */
    private function computeNavigation(): array
    {
        $navigableResources = $this->getNavigableResources();
        $navigableSlugs = array_fill_keys(
            array_map(fn (AbstractResource $resource): string => $resource->getSlug(), $navigableResources),
            true,
        );

        $navigation = $this->buildDashboardsNavigation();
        $dashboard = $this->dashboardRegistry->get();
        if ($dashboard !== null) {
            $items = $dashboard->configureNavigation();
            if ($items !== []) {
                $resolved = [];
                $groupedSlugs = [];
                $hasGroup = false;

                foreach ($items as $item) {
                    if ($item instanceof NavigationGroup) {
                        $groupPermission = $item->getPermission();
                        if ($groupPermission !== null && !$this->security->isGranted($groupPermission)) {
                            continue;
                        }
                        $hasGroup = true;
                        $resources = array_values(array_filter(
                            array_map(
                                fn (string $class) => $this->registry->getByClass($class),
                                array_unique($item->getResourceClasses())
                            ),
                            fn (?AbstractResource $resource): bool => $resource !== null && isset($navigableSlugs[$resource->getSlug()]),
                        ));
                        $uniqueResources = [];
                        foreach ($resources as $resource) {
                            if (!isset($groupedSlugs[$resource->getSlug()])) {
                                $groupedSlugs[$resource->getSlug()] = true;
                                $uniqueResources[] = $resource;
                            }
                        }
                        if ($uniqueResources !== []) {
                            $resolved[] = [
                                'type' => 'group',
                                'label' => $item->getLabel(),
                                'icon' => $item->getIcon(),
                                'collapsible' => $item->isCollapsible(),
                                'openByDefault' => $item->isOpenByDefault(),
                                'resources' => array_map(
                                    fn (AbstractResource $r) => ['resource' => $r, 'badge' => $r->resolveBadge(), 'badgeColor' => $r->resolveBadgeColor()],
                                    $uniqueResources,
                                ),
                            ];
                        }
                    } elseif ($item instanceof NavigationLink) {
                        $linkPermission = $item->getPermission();
                        if ($linkPermission !== null && !$this->security->isGranted($linkPermission)) {
                            continue;
                        }
                        $resolved[] = ['type' => 'link', 'label' => $item->getLabel(), 'url' => $item->getUrl()];
                    } elseif ($item instanceof NavigationDashboard) {
                        $dashPermission = $item->getPermission();
                        if ($dashPermission !== null && !$this->security->isGranted($dashPermission)) {
                            continue;
                        }
                        $dashboardEntry = $this->dashboardRegistry->getByClass($item->getDashboardClass());
                        if ($dashboardEntry === null) {
                            continue;
                        }
                        $resolved[] = $this->resolveDashboardLinkEntry($dashboardEntry, $item->getCustomLabel());
                    } elseif ($item instanceof NavigationSeparator) {
                        $resolved[] = ['type' => 'separator'];
                    }
                }

                if ($hasGroup) {
                    $ungrouped = array_values(array_filter(
                        $navigableResources,
                        fn (AbstractResource $r) => !isset($groupedSlugs[$r->getSlug()])
                    ));

                    if ($ungrouped !== []) {
                        $resolved[] = [
                            'type' => 'group',
                            'label' => '',
                            'icon' => '',
                            'collapsible' => false,
                            'openByDefault' => true,
                            'resources' => array_map(
                                fn (AbstractResource $r) => ['resource' => $r, 'badge' => $r->resolveBadge(), 'badgeColor' => $r->resolveBadgeColor()],
                                $ungrouped,
                            ),
                        ];
                    }
                }

                return $this->addPagesToNavigation(array_merge($navigation, $resolved));
            }
        }

        return $this->addPagesToNavigation(array_merge($navigation, [['type' => 'group', 'label' => '', 'icon' => '', 'collapsible' => false, 'openByDefault' => true, 'resources' => array_map(
            fn (AbstractResource $r) => ['resource' => $r, 'badge' => $r->resolveBadge(), 'badgeColor' => $r->resolveBadgeColor()],
            $navigableResources,
        )]]));
    }

    /** @return array<string, mixed> */
    private function resolveDashboardLinkEntry(AbstractDashboard $dashboard, ?string $customLabel): array
    {
        $slug = $dashboard->getSlug();
        $url = $slug !== ''
            ? $this->urlGenerator->generate('admin_dashboard_slug', ['slug' => $slug])
            : $this->urlGenerator->generate('admin_dashboard');

        return [
            'type' => 'dashboard_link',
            'label' => $customLabel ?? $dashboard->getLabel(),
            'url' => $url,
            'slug' => $slug,
        ];
    }

    /**
     * Returns dashboard navigation entries when multiple dashboards are declared.
     * When there is only one dashboard (or none), returns an empty array so the
     * single-dashboard behaviour is preserved (no "Dashboards" section in the sidebar).
     *
     * @return list<array<string, mixed>>
     */
    private function buildDashboardsNavigation(): array
    {
        if ($this->dashboardRegistry->count() <= 1) {
            return [];
        }

        $entries = [];
        foreach ($this->dashboardRegistry->all() as $dashboard) {
            $requiredRole = $dashboard->getRequiredRole();
            if ($requiredRole !== null && !$this->security->isGranted($requiredRole)) {
                continue;
            }

            $slug = $dashboard->getSlug();
            $url = $slug !== ''
                ? $this->urlGenerator->generate('admin_dashboard_slug', ['slug' => $slug])
                : $this->urlGenerator->generate('admin_dashboard');

            $entries[] = [
                'slug' => $slug,
                'label' => $dashboard->getLabel(),
                'icon' => $dashboard->getIcon(),
                'url' => $url,
            ];
        }

        if ($entries === []) {
            return [];
        }

        return [['type' => 'dashboards', 'entries' => $entries]];
    }

    /**
     * @param list<array<string, mixed>> $navigation
     *
     * @return list<array<string, mixed>>
     */
    private function addPagesToNavigation(array $navigation): array
    {
        foreach ($this->pageRegistry->all() as $page) {
            if (!$this->isPageGranted($page)) {
                continue;
            }

            $groupIndex = null;
            foreach ($navigation as $index => $item) {
                if ('group' === ($item['type'] ?? null) && $item['label'] === $page->getGroup()) {
                    $groupIndex = $index;
                    break;
                }
            }

            if (null === $groupIndex) {
                $navigation[] = [
                    'type' => 'group',
                    'label' => $page->getGroup(),
                    'icon' => '',
                    'collapsible' => false,
                    'openByDefault' => true,
                    'resources' => [],
                    'pages' => [],
                ];
                $groupIndex = array_key_last($navigation);
            }

            $navigation[$groupIndex]['pages'] ??= [];
            $navigation[$groupIndex]['pages'][] = $page;
        }

        return $navigation;
    }

    private function isPageGranted(AbstractAdminPage $page): bool
    {
        return null === $page->getRole() || $this->security->isGranted($page->getRole());
    }

    /** @return list<AbstractResource> */
    public function getNavigableResources(): array
    {
        return array_values(array_filter(
            $this->registry->all(),
            fn (AbstractResource $resource): bool => $this->security->isGranted(
                AdminPermission::List->value,
                new AdminAuthorizationSubject($resource),
            ),
        ));
    }
}
