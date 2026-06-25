<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Routing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Routing\AdminRouteLoader;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;

final class AdminRouteLoaderTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, list<string>, array<string, string>}>
     */
    public static function routeProvider(): iterable
    {
        yield 'dashboard' => ['admin_dashboard', '/back-office', [], []];
        yield 'dashboard slug' => ['admin_dashboard_slug', '/back-office/dashboard/{slug}', ['GET'], ['slug' => '[a-z0-9-]+']];
        yield 'locale switch' => ['admin_locale_switch', '/back-office/_locale', ['POST'], []];
        yield 'resource list' => ['admin_resource_list', '/back-office/{resourceSlug}', [], []];
        yield 'resource new' => ['admin_resource_new', '/back-office/{resourceSlug}/new', [], []];
        yield 'resource export' => ['admin_resource_export', '/back-office/{resourceSlug}/export', ['GET'], []];
        yield 'resource import' => ['admin_resource_import', '/back-office/{resourceSlug}/import', ['GET', 'POST'], []];
        yield 'relation list' => ['admin_relation_list', '/back-office/{resourceSlug}/{id}/relation/{relationship}', ['GET'], ['id' => '[^/]+']];
        yield 'relation new' => ['admin_relation_new', '/back-office/{resourceSlug}/{id}/relation/{relationship}/new', ['GET', 'POST'], ['id' => '[^/]+']];
        yield 'relation edit' => ['admin_relation_edit', '/back-office/{resourceSlug}/{id}/relation/{relationship}/{relId}/edit', ['GET', 'POST'], ['id' => '[^/]+', 'relId' => '[^/]+']];
        yield 'relation delete' => ['admin_relation_delete', '/back-office/{resourceSlug}/{id}/relation/{relationship}/{relId}/delete', ['POST'], ['id' => '[^/]+', 'relId' => '[^/]+']];
        yield 'resource show' => ['admin_resource_show', '/back-office/{resourceSlug}/{id}', [], ['id' => '[^/]+']];
        yield 'resource edit' => ['admin_resource_edit', '/back-office/{resourceSlug}/{id}/edit', [], ['id' => '[^/]+']];
        yield 'resource delete' => ['admin_resource_delete', '/back-office/{resourceSlug}/{id}/delete', ['POST'], ['id' => '[^/]+']];
        yield 'resource restore' => ['admin_resource_restore', '/back-office/{resourceSlug}/{id}/restore', ['POST'], ['id' => '[^/]+']];
        yield 'resource bulk' => ['admin_resource_bulk', '/back-office/{resourceSlug}/bulk/{action}', ['POST'], []];
        yield 'modal action form' => ['admin_modal_action_form', '/back-office/{resourceSlug}/{id}/modal/{action}', ['GET'], ['id' => '[^/]+']];
        yield 'modal action submit' => ['admin_modal_action_submit', '/back-office/{resourceSlug}/{id}/modal/{action}', ['POST'], ['id' => '[^/]+']];
        yield 'inline modal form' => ['admin_resource_modal_form', '/back-office/{resourceSlug}/inline-modal/{action}/{id}', ['GET'], ['id' => '[^/]+']];
        yield 'inline modal submit' => ['admin_resource_modal_submit', '/back-office/{resourceSlug}/inline-modal/{action}/{id}', ['POST'], ['id' => '[^/]+']];
    }

    /**
     * @param list<string>          $methods
     * @param array<string, string> $requirements
     */
    #[DataProvider('routeProvider')]
    public function testLoadsExpectedRoutesWithCustomPrefix(
        string $name,
        string $path,
        array $methods,
        array $requirements,
    ): void {
        $routes = (new AdminRouteLoader('/back-office/'))();
        $route = $routes->get($name);

        self::assertInstanceOf(Route::class, $route);
        self::assertSame($path, $route->getPath());
        self::assertSame($methods, $route->getMethods());

        foreach ($requirements as $parameter => $requirement) {
            self::assertSame($requirement, $route->getRequirement($parameter));
        }
    }

    public function testRouteAcceptsUuidId(): void
    {
        $routes = (new AdminRouteLoader('/admin'))();
        $matcher = new UrlMatcher($routes, new RequestContext());

        $params = $matcher->match('/admin/product/550e8400-e29b-41d4-a716-446655440000');

        self::assertSame('admin_resource_show', $params['_route']);
        self::assertSame('550e8400-e29b-41d4-a716-446655440000', $params['id']);
    }

    public function testLoadsCustomPagesBeforeResourceCatchAllRoute(): void
    {
        $page = new #[AsAdminPage('/features', 'Features')] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'admin/features.html.twig'; }
        };
        $routes = (new AdminRouteLoader('/admin', new AdminPageRegistry([$page])))();
        $matcher = new UrlMatcher($routes, new RequestContext());

        $route = $routes->get('admin_page_features');
        self::assertInstanceOf(Route::class, $route);
        self::assertSame('/admin/features', $route->getPath());
        self::assertSame(['GET'], $route->getMethods());
        self::assertSame('admin_page_features', $matcher->match('/admin/features')['_route']);
    }

    public function testRouteAcceptsStringId(): void
    {
        $routes = (new AdminRouteLoader('/admin'))();
        $matcher = new UrlMatcher($routes, new RequestContext());

        $params = $matcher->match('/admin/product/my-custom-slug/edit');

        self::assertSame('admin_resource_edit', $params['_route']);
        self::assertSame('my-custom-slug', $params['id']);
    }

    public function testDefaultPrefixRoutesDashboardToAdminPath(): void
    {
        $routes = (new AdminRouteLoader('/admin'))();

        self::assertSame('/admin', $routes->get('admin_dashboard')?->getPath());
    }

    public function testEmptyPrefixRoutesDashboardToRootPath(): void
    {
        $routes = (new AdminRouteLoader('/'))();

        self::assertSame('/', $routes->get('admin_dashboard')?->getPath());
    }

    public function testGeneratedRoutesMatchConfigurationDocumentation(): void
    {
        $documentedRoutes = $this->documentedConfigurationRoutes();
        $routes = (new AdminRouteLoader('/admin'))();

        self::assertSame(array_keys($documentedRoutes), array_keys($routes->all()));

        foreach ($documentedRoutes as $name => $expected) {
            $route = $routes->get($name);

            self::assertInstanceOf(Route::class, $route);
            self::assertSame($expected['path'], $route->getPath(), $name);
            self::assertSame($this->normalizeDocumentedMethods($expected['methods']), $route->getMethods(), $name);
        }
    }

    /**
     * @return array<string, array{path: string, methods: string}>
     */
    private function documentedConfigurationRoutes(): array
    {
        $contents = file_get_contents(\dirname(__DIR__, 3) . '/docs/configuration.md');

        self::assertIsString($contents);

        preg_match_all('/^\| `(admin_[^`]+)` \| `([^`]+)` \| ([^|]+) \|/m', $contents, $matches, \PREG_SET_ORDER);

        $routes = [];
        foreach ($matches as $match) {
            $routes[$match[1]] = [
                'path' => $match[2],
                'methods' => trim($match[3]),
            ];
        }

        self::assertNotSame([], $routes);

        return $routes;
    }

    /**
     * @return list<string>
     */
    private function normalizeDocumentedMethods(string $methods): array
    {
        if ('ANY' === $methods) {
            return [];
        }

        return explode('/', $methods);
    }
}
