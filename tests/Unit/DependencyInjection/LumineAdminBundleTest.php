<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\DependencyInjection;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sensiolabs\LumineAdminBundle\Controller\AdminController;
use Sensiolabs\LumineAdminBundle\LumineAdminBundle;
use Sensiolabs\LumineAdminBundle\Routing\AdminRouteLoader;
use Sensiolabs\LumineAdminBundle\Twig\AdminExtension;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\StimulusBundle\DependencyInjection\StimulusExtension;

final class LumineAdminBundleTest extends TestCase
{
    public function testDefaultConfigurationLoadsExpectedParameters(): void
    {
        $container = $this->loadBundle();

        self::assertSame('Administration', $container->getParameter('lumine_admin.title'));
        self::assertSame('/admin', $container->getParameter('lumine_admin.route_prefix'));
        self::assertSame('indigo', $container->getParameter('lumine_admin.primary_color'));
        self::assertFalse($container->getParameter('lumine_admin.dark_mode'));
        self::assertSame(['en', 'fr'], $container->getParameter('lumine_admin.locales'));
        self::assertSame(['ar', 'he', 'fa', 'ur'], $container->getParameter('lumine_admin.rtl_locales'));
        self::assertSame([
            'guard_role' => 'ROLE_ADMIN',
            'logout_route' => 'app_logout',
        ], $container->getParameter('lumine_admin.security'));
        self::assertSame([
            'enabled' => true,
            'create' => true,
            'update' => true,
            'delete' => true,
            'replicate' => true,
        ], $container->getParameter('lumine_admin.events'));
        self::assertSame([
            'enabled' => false,
            'entity_class' => null,
        ], $container->getParameter('lumine_admin.audit_log'));
    }

    public function testCustomConfigurationLoadsExpectedParameters(): void
    {
        $container = $this->loadBundle([
            'title' => 'Back Office',
            'route_prefix' => '/back-office',
            'primary_color' => 'emerald',
            'dark_mode' => true,
            'locales' => ['fr', 'en'],
            'rtl_locales' => ['ar'],
            'security' => [
                'guard_role' => 'ROLE_BACK_OFFICE',
                'logout_route' => 'security_logout',
            ],
        ]);

        self::assertSame('Back Office', $container->getParameter('lumine_admin.title'));
        self::assertSame('/back-office', $container->getParameter('lumine_admin.route_prefix'));
        self::assertSame('emerald', $container->getParameter('lumine_admin.primary_color'));
        self::assertTrue($container->getParameter('lumine_admin.dark_mode'));
        self::assertSame(['fr', 'en'], $container->getParameter('lumine_admin.locales'));
        self::assertSame(['ar'], $container->getParameter('lumine_admin.rtl_locales'));
        self::assertSame([
            'guard_role' => 'ROLE_BACK_OFFICE',
            'logout_route' => 'security_logout',
        ], $container->getParameter('lumine_admin.security'));
    }

    #[DataProvider('invalidPrimaryColorProvider')]
    public function testPrimaryColorRejectsValuesThatCannotFormSafeCssVariableNames(mixed $primaryColor): void
    {
        $this->expectException(\Symfony\Component\Config\Definition\Exception\InvalidConfigurationException::class);
        $this->expectExceptionMessage('The "lumine_admin.primary_color" option must be a Tailwind color name');

        $this->loadBundle(['primary_color' => $primaryColor]);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidPrimaryColorProvider(): iterable
    {
        yield 'CSS injection' => ['indigo; color: red'];
        yield 'CSS variable namespace recursion' => ['primary'];
        yield 'non-string value' => [500];
    }

    public function testServicesReceiveConfigurationParametersThroughAutowiringAttributes(): void
    {
        $container = $this->loadBundle([
            'title' => 'Operations',
            'route_prefix' => '/ops',
            'primary_color' => 'rose',
            'dark_mode' => true,
            'security' => [
                'guard_role' => 'ROLE_OPS',
                'logout_route' => 'ops_logout',
            ],
        ], publicServiceIds: [
            AdminController::class,
            AdminExtension::class,
            AdminRouteLoader::class,
        ], compile: true);

        $adminExtension = $container->getDefinition(AdminExtension::class);
        self::assertSame('Operations', $adminExtension->getArgument(0));
        self::assertSame('rose', $adminExtension->getArgument(1));
        self::assertTrue($adminExtension->getArgument(2));
        self::assertFalse($adminExtension->getArgument(3));
        self::assertSame(['en', 'fr'], $adminExtension->getArgument(4));
        self::assertSame(['ar', 'he', 'fa', 'ur'], $adminExtension->getArgument(5));
        self::assertSame([
            'guard_role' => 'ROLE_OPS',
            'logout_route' => 'ops_logout',
        ], $adminExtension->getArgument(6));

        $routeLoader = $container->getDefinition(AdminRouteLoader::class);
        self::assertSame('/ops', $routeLoader->getArgument(0));

        $controller = $container->getDefinition(AdminController::class);
        self::assertSame([
            'guard_role' => 'ROLE_OPS',
            'logout_route' => 'ops_logout',
        ], $controller->getArgument(7));
    }

    public function testAuditLogSubscriberIsNotRegisteredWhenDisabled(): void
    {
        $container = $this->loadBundle();

        self::assertFalse($container->has(\Sensiolabs\LumineAdminBundle\EventSubscriber\AuditLogSubscriber::class));
    }

    public function testAuditLogSubscriberIsRegisteredWhenEnabledWithEntityClass(): void
    {
        $container = $this->loadBundle([
            'audit_log' => [
                'enabled' => true,
                'entity_class' => \stdClass::class,
            ],
        ]);

        self::assertTrue($container->has(\Sensiolabs\LumineAdminBundle\EventSubscriber\AuditLogSubscriber::class));
        $definition = $container->getDefinition(\Sensiolabs\LumineAdminBundle\EventSubscriber\AuditLogSubscriber::class);
        self::assertSame(\stdClass::class, $definition->getArgument('$auditLogEntityClass'));
    }

    public function testAuditLogSubscriberIsNotRegisteredWhenEnabledWithoutEntityClass(): void
    {
        $container = $this->loadBundle([
            'audit_log' => [
                'enabled' => true,
                'entity_class' => null,
            ],
        ]);

        self::assertFalse($container->has(\Sensiolabs\LumineAdminBundle\EventSubscriber\AuditLogSubscriber::class));
    }

    public function testPrependRegistersFrameworkAndTwigIntegration(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig');

        $this->bundle()->getContainerExtension()?->prepend($container);

        self::assertSame([
            [
                'translator' => ['paths' => [\dirname(__DIR__, 3) . '/translations']],
                'asset_mapper' => ['paths' => [\dirname(__DIR__, 3) . '/assets']],
            ],
        ], $container->getExtensionConfig('framework'));
        self::assertSame([
            [
                'form_themes' => ['@LumineAdmin/form/lumine_form_theme.html.twig'],
            ],
        ], $container->getExtensionConfig('twig'));
    }

    public function testPrependRegistersStimulusIntegrationWhenExtensionIsAvailable(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig', 'stimulus');

        $this->bundle()->getContainerExtension()?->prepend($container);

        self::assertSame([
            [
                'controller_paths' => [
                    \dirname(__DIR__, 3) . '/assets/controllers',
                    '%kernel.project_dir%/assets/controllers',
                ],
            ],
        ], $container->getExtensionConfig('stimulus'));
    }

    /**
     * `controller_paths` defaults to `%kernel.project_dir%/assets/controllers`, and that
     * default is dropped as soon as any source configures the node — so prepending only
     * our own path would silently unregister the application's own controllers.
     */
    public function testPrependKeepsTheApplicationControllersDirectoryAliveNextToTheBundleOne(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig', 'stimulus');
        // The kernel pushes an empty config for every registered extension before the
        // prepend passes run; it must not be mistaken for application configuration.
        $container->loadFromExtension('stimulus', []);

        $this->bundle()->getContainerExtension()?->prepend($container);

        $paths = array_merge(...array_column($container->getExtensionConfig('stimulus'), 'controller_paths'));
        self::assertSame([
            \dirname(__DIR__, 3) . '/assets/controllers',
            '%kernel.project_dir%/assets/controllers',
        ], $paths);
    }

    public function testPrependDoesNotDuplicateTheApplicationControllersDirectoryWhenItIsAlreadyDeclared(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig', 'stimulus');
        $container->loadFromExtension('stimulus', [
            'controller_paths' => ['%kernel.project_dir%/assets/controllers'],
        ]);

        $this->bundle()->getContainerExtension()?->prepend($container);

        $paths = array_merge(...array_column($container->getExtensionConfig('stimulus'), 'controller_paths'));
        self::assertSame([
            '%kernel.project_dir%/assets/controllers',
            \dirname(__DIR__, 3) . '/assets/controllers',
        ], $paths);
    }

    public function testPrependLeavesAnApplicationThatRelocatedItsControllersDirectoryAlone(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig', 'stimulus');
        $container->loadFromExtension('stimulus', [
            'controller_paths' => ['%kernel.project_dir%/assets/js/controllers'],
        ]);

        $this->bundle()->getContainerExtension()?->prepend($container);

        $paths = array_merge(...array_column($container->getExtensionConfig('stimulus'), 'controller_paths'));
        self::assertSame([
            '%kernel.project_dir%/assets/js/controllers',
            \dirname(__DIR__, 3) . '/assets/controllers',
        ], $paths);
    }

    /**
     * End-to-end guard against the regression itself: what matters is not what we
     * prepend, but what StimulusBundle ends up with once its own configuration tree
     * has merged the sources and applied (or dropped) its default value.
     */
    public function testStimulusEndsUpWithBothControllerDirectoriesOnceTheConfigurationIsProcessed(): void
    {
        if (!class_exists(StimulusExtension::class)) {
            self::markTestSkipped('symfony/stimulus-bundle is not installed.');
        }

        $container = $this->newContainerWithExtensions('framework', 'twig');
        $container->registerExtension($stimulus = new StimulusExtension());
        $container->loadFromExtension('stimulus', []);

        $this->bundle()->getContainerExtension()?->prepend($container);
        $stimulus->load($container->getExtensionConfig('stimulus'), $container);

        $generator = $container->findDefinition('stimulus.asset_mapper.controllers_map_generator');
        self::assertSame([
            \dirname(__DIR__, 3) . '/assets/controllers',
            '%kernel.project_dir%/assets/controllers',
        ], $generator->getArgument(2));
    }

    public function testPrependSkipsTheApplicationControllersDirectoryWhenItDoesNotExist(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig', 'stimulus');
        $container->setParameter('kernel.project_dir', \dirname(__DIR__, 3) . '/app/var');

        $this->bundle()->getContainerExtension()?->prepend($container);

        self::assertSame([
            [
                'controller_paths' => [\dirname(__DIR__, 3) . '/assets/controllers'],
            ],
        ], $container->getExtensionConfig('stimulus'));
    }

    public function testPrependSkipsStimulusIntegrationWhenExtensionIsUnavailable(): void
    {
        $container = $this->newContainerWithExtensions('framework', 'twig');

        $this->bundle()->getContainerExtension()?->prepend($container);

        self::assertSame([], $container->getExtensionConfig('stimulus'));
    }

    /**
     * @param array<string, mixed> $config
     * @param list<string>         $publicServiceIds
     */
    private function loadBundle(array $config = [], array $publicServiceIds = [], bool $compile = false): ContainerBuilder
    {
        $container = $this->newContainer();
        $this->bundle()->build($container);
        $this->bundle()->getContainerExtension()?->load([$config], $container);

        foreach ($publicServiceIds as $id) {
            $container->getDefinition($id)->setPublic(true);
        }

        if ($compile) {
            $container->compile();
        }

        return $container;
    }

    private function bundle(): LumineAdminBundle
    {
        return new LumineAdminBundle();
    }

    private function newContainerWithExtensions(string ...$aliases): ContainerBuilder
    {
        $container = $this->newContainer();

        foreach ($aliases as $alias) {
            $container->registerExtension(new NoopExtension($alias));
        }

        return $container;
    }

    private function newContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', true);
        $container->setParameter('kernel.project_dir', \dirname(__DIR__, 3) . '/app');
        $container->setParameter('kernel.build_dir', \dirname(__DIR__, 3) . '/app/var/cache/test');
        $container->setParameter('kernel.cache_dir', \dirname(__DIR__, 3) . '/app/var/cache/test');
        $container->setParameter('kernel.logs_dir', \dirname(__DIR__, 3) . '/app/var/log');
        $container->register(EntityManagerInterface::class)->setSynthetic(true);
        $container->register(RequestStack::class)->setSynthetic(true);
        $container->register(PropertyAccessorInterface::class)->setSynthetic(true);
        $container->register(UrlGeneratorInterface::class)->setSynthetic(true);
        $container->register(TranslatorInterface::class)->setSynthetic(true);
        $container->register(Security::class)->setSynthetic(true);
        $container->register(RouterInterface::class)->setSynthetic(true);
        $container->register(EventDispatcherInterface::class)->setSynthetic(true);
        $container->setAlias(ContainerInterface::class, 'service_container');

        return $container;
    }
}

final class NoopExtension extends Extension
{
    public function __construct(private readonly string $alias)
    {
    }

    public function getAlias(): string
    {
        return $this->alias;
    }

    /**
     * @param array<array<string, mixed>> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
    }
}
