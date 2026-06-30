<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Navigation;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry;
use Sensiolabs\LumineAdminBundle\Dashboard\Filter\DashboardFilter;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationDashboard;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationGroup;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationLink;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationResolver;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationSeparator;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class NavigationResolverTest extends TestCase
{
    private EntityManagerInterface $em;
    private Security $security;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->security = $this->createMock(Security::class);
        $this->security->method('isGranted')->willReturn(true);
    }

    private function makeResolver(
        array $resources = [],
        ?AbstractDashboard $dashboard = null,
        array $pages = [],
        ?Security $security = null,
        ?UrlGeneratorInterface $urlGenerator = null,
    ): NavigationResolver {
        $registry = new ResourceRegistry($resources);
        $dashboardRegistry = new DashboardRegistry($dashboard !== null ? [$dashboard] : []);
        $pageRegistry = new AdminPageRegistry($pages);

        if ($urlGenerator === null) {
            $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
            $urlGenerator->method('generate')->willReturn('/admin');
        }

        return new NavigationResolver($dashboardRegistry, $registry, $this->em, $pageRegistry, $security ?? $this->security, $urlGenerator);
    }

    // --- Catch-all group (no dashboard configured) ---

    public function testResolveWithoutDashboardReturnsSingleCatchAllGroup(): void
    {
        $resolver = $this->makeResolver([
            new NavResolverProductResource(),
            new NavResolverUserResource(),
        ]);

        $result = $resolver->resolve();

        self::assertCount(1, $result);
        self::assertSame('group', $result[0]['type']);
        self::assertSame('', $result[0]['label']);
        self::assertCount(2, $result[0]['resources']);
    }

    public function testResolveWithoutDashboardFiltersOutUnauthorizedResources(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(false);

        $resolver = $this->makeResolver([new NavResolverProductResource()], security: $security);

        $result = $resolver->resolve();

        self::assertCount(1, $result);
        self::assertSame([], $result[0]['resources']);
    }

    // --- Dashboard with NavigationGroup ---

    public function testResolveWithNavigationGroupsGroupsResources(): void
    {
        $productResource = new NavResolverProductResource();
        $userResource = new NavResolverUserResource();

        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [
                    NavigationGroup::make('Catalogue')->add(NavResolverProductResource::class),
                    NavigationGroup::make('Users')->add(NavResolverUserResource::class),
                ];
            }
        };

        $resolver = $this->makeResolver([$productResource, $userResource], $dashboard);
        $result = $resolver->resolve();

        $groups = array_values(array_filter($result, fn ($item) => $item['type'] === 'group'));
        self::assertCount(2, $groups);

        $labels = array_column($groups, 'label');
        self::assertContains('Catalogue', $labels);
        self::assertContains('Users', $labels);
    }

    public function testResolveWithNavigationGroupAndUngroupedResourceAddsEphemeralGroup(): void
    {
        $productResource = new NavResolverProductResource();
        $userResource = new NavResolverUserResource();

        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationGroup::make('Catalogue')->add(NavResolverProductResource::class)];
            }
        };

        $resolver = $this->makeResolver([$productResource, $userResource], $dashboard);
        $result = $resolver->resolve();

        $groups = array_values(array_filter($result, fn ($item) => $item['type'] === 'group'));
        self::assertCount(2, $groups);

        $catchAll = array_values(array_filter($groups, fn ($g) => $g['label'] === ''));
        self::assertCount(1, $catchAll);
        self::assertCount(1, $catchAll[0]['resources']);
        self::assertSame($userResource, $catchAll[0]['resources'][0]['resource']);
    }

    // --- NavigationLink and NavigationSeparator ---

    public function testResolveWithNavigationLinkIncludesLinkEntry(): void
    {
        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationLink::make('External', 'https://example.com')];
            }
        };

        $resolver = $this->makeResolver([], $dashboard);
        $result = $resolver->resolve();

        $links = array_values(array_filter($result, fn ($item) => $item['type'] === 'link'));
        self::assertCount(1, $links);
        self::assertSame('External', $links[0]['label']);
        self::assertSame('https://example.com', $links[0]['url']);
    }

    public function testResolveWithNavigationSeparatorIncludesSeparatorEntry(): void
    {
        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationSeparator::make()];
            }
        };

        $resolver = $this->makeResolver([], $dashboard);
        $result = $resolver->resolve();

        $separators = array_values(array_filter($result, fn ($item) => $item['type'] === 'separator'));
        self::assertCount(1, $separators);
    }

    // --- Pages added to navigation ---

    public function testPagesAreAddedToMatchingGroup(): void
    {
        $productResource = new NavResolverProductResource();

        $dashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationGroup::make('Catalogue')->add(NavResolverProductResource::class)];
            }
        };

        $page = new NavResolverCataloguePage();

        $resolver = $this->makeResolver([$productResource], $dashboard, [$page]);
        $result = $resolver->resolve();

        $catalogueGroup = array_values(array_filter($result, fn ($item) => $item['type'] === 'group' && $item['label'] === 'Catalogue'));
        self::assertCount(1, $catalogueGroup);
        self::assertArrayHasKey('pages', $catalogueGroup[0]);
        self::assertCount(1, $catalogueGroup[0]['pages']);
        self::assertSame($page, $catalogueGroup[0]['pages'][0]);
    }

    public function testPageCreatesNewGroupWhenNoMatchingGroup(): void
    {
        $page = new NavResolverReportingPage();

        $resolver = $this->makeResolver([], null, [$page]);
        $result = $resolver->resolve();

        $reportingGroup = array_values(array_filter($result, fn ($item) => $item['type'] === 'group' && $item['label'] === 'Reporting'));
        self::assertCount(1, $reportingGroup);
        self::assertSame($page, $reportingGroup[0]['pages'][0]);
    }

    public function testPageWithRoleIsFilteredWhenAccessDenied(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturnCallback(
            fn (string $attr) => $attr !== 'ROLE_SUPER_ADMIN'
        );

        $page = new NavResolverAdminOnlyPage();

        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/admin');

        $resolver = new NavigationResolver(
            new DashboardRegistry([]),
            new ResourceRegistry([]),
            $this->em,
            new AdminPageRegistry([$page]),
            $security,
            $urlGenerator,
        );

        $result = $resolver->resolve();
        $allPages = [];
        foreach ($result as $item) {
            foreach ($item['pages'] ?? [] as $p) {
                $allPages[] = $p;
            }
        }

        self::assertEmpty($allPages);
    }

    // --- NavigationDashboard ---

    public function testResolveWithNavigationDashboardIncludesDashboardLinkEntry(): void
    {
        $dashboard = new NavResolverHrDashboard();

        $parentDashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationDashboard::make(NavResolverHrDashboard::class)];
            }
        };

        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')
            ->willReturnCallback(fn (string $name, array $params = []) => $name === 'admin_dashboard_slug'
                ? '/admin/dashboard/' . ($params['slug'] ?? '')
                : '/admin/dashboard');

        // parentDashboard first so DashboardRegistry::get() returns it (drives configureNavigation)
        $registry = new DashboardRegistry([$parentDashboard, $dashboard]);
        $resolver = new NavigationResolver($registry, new \Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry([]), $this->em, new \Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry([]), $this->security, $urlGenerator);

        $result = $resolver->resolve();

        $links = array_values(array_filter($result, fn ($item) => $item['type'] === 'dashboard_link'));
        self::assertCount(1, $links);
        self::assertSame('Human Resources', $links[0]['label']);
        self::assertSame('/admin/dashboard/hr', $links[0]['url']);
        self::assertSame('hr', $links[0]['slug']);
    }

    public function testResolveWithNavigationDashboardUsesCustomLabelWhenProvided(): void
    {
        $dashboard = new NavResolverHrDashboard();

        $parentDashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationDashboard::make(NavResolverHrDashboard::class, label: 'nav.link.hr_dashboard')];
            }
        };

        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/admin/dashboard/hr');

        $registry = new DashboardRegistry([$parentDashboard, $dashboard]);
        $resolver = new NavigationResolver($registry, new \Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry([]), $this->em, new \Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry([]), $this->security, $urlGenerator);

        $result = $resolver->resolve();

        $links = array_values(array_filter($result, fn ($item) => $item['type'] === 'dashboard_link'));
        self::assertCount(1, $links);
        self::assertSame('nav.link.hr_dashboard', $links[0]['label']);
    }

    public function testResolveWithNavigationDashboardSkipsUnknownDashboardClass(): void
    {
        $parentDashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationDashboard::make(NavResolverHrDashboard::class)];
            }
        };

        // NavResolverHrDashboard is NOT registered in the registry — only the parent is
        $registry = new DashboardRegistry([$parentDashboard]);
        $resolver = new NavigationResolver($registry, new \Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry([]), $this->em, new \Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry([]), $this->security, $this->createMock(UrlGeneratorInterface::class));

        $result = $resolver->resolve();

        $links = array_values(array_filter($result, fn ($item) => $item['type'] === 'dashboard_link'));
        self::assertCount(0, $links);
    }

    public function testResolveWithNavigationDashboardFiltersOutWhenPermissionDenied(): void
    {
        $dashboard = new NavResolverHrDashboard();

        $parentDashboard = new class extends AbstractDashboard {
            public function configureWidgets(): array { return []; }

            public function configureNavigation(): array
            {
                return [NavigationDashboard::make(NavResolverHrDashboard::class)->setPermission('ROLE_HR_ADMIN')];
            }
        };

        $security = $this->createMock(\Symfony\Bundle\SecurityBundle\Security::class);
        $security->method('isGranted')->willReturnCallback(
            fn (string $attr) => $attr !== 'ROLE_HR_ADMIN',
        );

        $registry = new DashboardRegistry([$parentDashboard, $dashboard]);
        $resolver = new NavigationResolver($registry, new \Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry([]), $this->em, new \Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry([]), $security, $this->createMock(UrlGeneratorInterface::class));

        $result = $resolver->resolve();

        $links = array_values(array_filter($result, fn ($item) => $item['type'] === 'dashboard_link'));
        self::assertCount(0, $links);
    }

    // --- Cache ---

    public function testResolveCachesBadgeCallbacks(): void
    {
        $calls = 0;
        $resource = new NavResolverTrackedResource($calls);

        $resolver = $this->makeResolver([$resource]);
        $resolver->resolve();
        $resolver->resolve();

        self::assertSame(1, $calls);
    }

    // --- resolveFilterOptions ---

    public function testResolveFilterOptionsWithArray(): void
    {
        $filter = DashboardFilter::make('status')->withOptions(['active' => 'Active', 'inactive' => 'Inactive']);
        $resolver = $this->makeResolver();

        $result = $resolver->resolveFilterOptions([$filter]);

        self::assertSame(['active' => 'Active', 'inactive' => 'Inactive'], $result['status']);
    }

    public function testResolveFilterOptionsWithClosure(): void
    {
        $filter = DashboardFilter::make('color')->withOptions(fn (EntityManagerInterface $em) => ['red' => 'Red', 'blue' => 'Blue']);
        $resolver = $this->makeResolver();

        $result = $resolver->resolveFilterOptions([$filter]);

        self::assertSame(['red' => 'Red', 'blue' => 'Blue'], $result['color']);
    }

    public function testResolveFilterOptionsWithBackedEnum(): void
    {
        $filter = DashboardFilter::make('type')->withOptions(NavResolverTestStatus::class);
        $resolver = $this->makeResolver();

        $result = $resolver->resolveFilterOptions([$filter]);

        self::assertArrayHasKey('type', $result);
        self::assertSame('Active', $result['type']['active']);
        self::assertSame('Inactive', $result['type']['inactive']);
    }

    public function testResolveFilterOptionsWithUnknownTypeReturnsEmpty(): void
    {
        $filter = DashboardFilter::make('misc');
        $resolver = $this->makeResolver();

        $result = $resolver->resolveFilterOptions([$filter]);

        self::assertSame([], $result['misc']);
    }
}

// --- Support classes ---

/** Fake entity classes for unique slugs */
class NavResolverProductEntity {}
class NavResolverUserEntity {}
class NavResolverTrackedEntity {}

#[AsAdminResource(slug: 'nav-products', label: 'Products')]
final class NavResolverProductResource extends AbstractResource
{
    public function getEntityClass(): string { return NavResolverProductEntity::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

#[AsAdminResource(slug: 'nav-users', label: 'Users')]
final class NavResolverUserResource extends AbstractResource
{
    public function getEntityClass(): string { return NavResolverUserEntity::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

#[AsAdminResource(slug: 'nav-tracked', label: 'Tracked')]
final class NavResolverTrackedResource extends AbstractResource
{
    public function __construct(private int &$calls)
    {
        parent::__construct();
        $this->setBadge(function () use (&$calls): int { return ++$calls; });
    }

    public function getEntityClass(): string { return NavResolverTrackedEntity::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

#[AsAdminPage(route: '/nav-stats', title: 'Stats', group: 'Catalogue')]
final class NavResolverCataloguePage extends AbstractAdminPage
{
    public function getTemplate(): string { return 'stats.html.twig'; }
}

#[AsAdminPage(route: '/nav-reports', title: 'Reports', group: 'Reporting')]
final class NavResolverReportingPage extends AbstractAdminPage
{
    public function getTemplate(): string { return 'reports.html.twig'; }
}

#[AsAdminPage(route: '/nav-admin-only', title: 'Admin Only', role: 'ROLE_SUPER_ADMIN')]
final class NavResolverAdminOnlyPage extends AbstractAdminPage
{
    public function getTemplate(): string { return 'admin_only.html.twig'; }
}

#[AsDashboard(slug: 'hr', label: 'Human Resources', icon: 'heroicons:users')]
final class NavResolverHrDashboard extends AbstractDashboard
{
    public function configureWidgets(): array { return []; }
}

enum NavResolverTestStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }
}
