<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Twig;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Twig\AdminExtension;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

final class AdminExtensionTest extends TestCase
{
    public function testGetGlobalsExposesConfiguredLogoutRoute(): void
    {
        $extension = $this->createExtension(routeExists: true);

        self::assertSame('app_logout', $extension->getGlobals()['admin']['logout_route']);
    }

    public function testGetGlobalsExposesConfiguredPrimaryColor(): void
    {
        $extension = $this->createExtension(routeExists: true, primaryColor: 'emerald');

        self::assertSame('emerald', $extension->getGlobals()['admin']['primary_color']);
    }

    public function testGetGlobalsReportsLogoutRouteExistsWhenRegistered(): void
    {
        $extension = $this->createExtension(routeExists: true);

        self::assertTrue($extension->getGlobals()['admin']['logout_route_exists']);
    }

    public function testGetGlobalsReportsLogoutRouteMissingWhenNotRegistered(): void
    {
        $extension = $this->createExtension(routeExists: false);

        self::assertFalse($extension->getGlobals()['admin']['logout_route_exists']);
    }

    public function testGetGlobalsExposesConfiguredRtlLocales(): void
    {
        $extension = $this->createExtension(routeExists: true);

        self::assertSame(['ar', 'he', 'fa', 'ur'], $extension->getGlobals()['admin']['rtl_locales']);
    }

    public function testGetGlobalsExposesXlsxAvailableAtRuntime(): void
    {
        $extension = $this->createExtension(routeExists: true);

        self::assertSame(
            class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class),
            $extension->getGlobals()['lumine_xlsx_available'],
        );
    }

    private function createExtension(bool $routeExists, string $primaryColor = 'indigo'): AdminExtension
    {
        $routes = new RouteCollection();

        if ($routeExists) {
            $routes->add('app_logout', new Route('/logout'));
        }

        $router = $this->createMock(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routes);

        return new AdminExtension(
            'Administration',
            $primaryColor,
            false,
            false,
            ['en', 'fr'],
            ['ar', 'he', 'fa', 'ur'],
            ['guard_role' => 'ROLE_ADMIN', 'logout_route' => 'app_logout'],
            ['enabled' => false],
            $router,
        );
    }
}
