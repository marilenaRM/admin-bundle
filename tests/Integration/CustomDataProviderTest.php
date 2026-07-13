<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sensiolabs\LumineAdminBundle\Component\ResourceListComponent;
use Sensiolabs\LumineAdminBundle\Controller\AdminController;
use Sensiolabs\LumineAdminBundle\Controller\InlineCreateController;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler\DataProviderPass;
use Sensiolabs\LumineAdminBundle\LumineAdminBundle;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationResolver;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataProvider;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface as DiContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Integration tests proving the bundle's DI wiring accepts a custom
 * DataProviderInterface implementation in place of DoctrineOrmDataProvider.
 */
final class CustomDataProviderTest extends TestCase
{
    /**
     * Proves that a custom DataProviderInterface implementation is accepted
     * by the bundle's container compilation — no LogicException is thrown.
     *
     * This simulates an application that overrides the default Doctrine provider
     * with its own implementation.
     */
    public function testContainerCompilationSucceedsWithCustomProvider(): void
    {
        $container = $this->loadBundle();

        // Override the default alias with InMemoryDataProvider
        $container->register(InMemoryDataProvider::class)->setSynthetic(true)->setPublic(true);
        $container->setAlias(DataProviderInterface::class, InMemoryDataProvider::class)->setPublic(true);

        // Should compile without LogicException
        $container->compile();

        self::assertTrue($container->hasAlias(DataProviderInterface::class));
        self::assertSame(InMemoryDataProvider::class, (string) $container->getAlias(DataProviderInterface::class));
    }

    /**
     * Proves that DataProviderPass accepts a custom provider when it is the only
     * DataProviderInterface implementation registered — simulating the "Doctrine absent"
     * scenario without manipulating class_exists.
     */
    public function testDataProviderPassAcceptsCustomProviderWithoutDoctrine(): void
    {
        $container = new ContainerBuilder();
        $container->register(InMemoryDataProvider::class)->setSynthetic(true)->setPublic(true);
        $container->setAlias(DataProviderInterface::class, InMemoryDataProvider::class)->setPublic(true);

        // Must NOT throw — a custom provider satisfies the DataProviderPass guard
        (new DataProviderPass())->process($container);

        $this->addToAssertionCount(1);
    }

    /**
     * Proves DataProviderPass throws a clear LogicException when no
     * DataProviderInterface implementation is registered.
     */
    public function testDataProviderPassThrowsWhenNoImplementationRegistered(): void
    {
        $container = new ContainerBuilder();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('No DataProviderInterface implementation found');

        (new DataProviderPass())->process($container);
    }

    /**
     * Proves the container compiles when doctrine/orm is absent: no
     * EntityManagerInterface service is registered, and the Doctrine-only
     * services (which loadExtension() registers only because
     * class_exists(EntityManager) is true inside the test process) are removed
     * to mirror a real installation without the package. The core path is
     * backed by the in-memory provider — no ServiceNotFoundException is thrown.
     */
    public function testContainerCompilesWithoutEntityManagerService(): void
    {
        $container = $this->loadBundle(withEntityManager: false);

        foreach ([
            \Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineOrmDataProvider::class,
            \Sensiolabs\LumineAdminBundle\Service\ExportService::class,
            \Sensiolabs\LumineAdminBundle\Service\ImportService::class,
            \Sensiolabs\LumineAdminBundle\Component\GlobalSearchComponent::class,
            \Sensiolabs\LumineAdminBundle\Controller\AutocompleteController::class,
        ] as $doctrineService) {
            if ($container->hasDefinition($doctrineService)) {
                $container->removeDefinition($doctrineService);
            }
        }

        // A custom, ORM-agnostic provider stands in for the Doctrine one.
        $container->register(InMemoryDataProvider::class)->setSynthetic(true)->setPublic(true);
        $container->setAlias(DataProviderInterface::class, InMemoryDataProvider::class)->setPublic(true);

        // Keep a core service public so its arguments are actually resolved at
        // compile time — this proves the core path no longer requires the EM.
        $container->getDefinition(NavigationResolver::class)->setPublic(true);

        // Must NOT throw ServiceNotFoundException for EntityManagerInterface.
        $container->compile();

        self::assertTrue($container->has(NavigationResolver::class));
        self::assertFalse($container->has(EntityManagerInterface::class));
        self::assertSame(
            InMemoryDataProvider::class,
            (string) $container->getAlias(DataProviderInterface::class),
        );
    }

    /**
     * Proves the four core services declare EntityManagerInterface as an
     * ignore-on-invalid dependency, so the container boots (injecting null)
     * when doctrine/orm is not installed.
     */
    public function testCoreServicesDeclareEntityManagerAsOptional(): void
    {
        $container = $this->loadBundle();

        foreach ([
            AdminController::class,
            ResourceListComponent::class,
            InlineCreateController::class,
            NavigationResolver::class,
        ] as $coreService) {
            $argument = $container->getDefinition($coreService)->getArgument('$em');

            self::assertInstanceOf(Reference::class, $argument, sprintf('%s must reference the EntityManager as a service.', $coreService));
            self::assertSame(
                DiContainerInterface::IGNORE_ON_INVALID_REFERENCE,
                $argument->getInvalidBehavior(),
                sprintf('%s must inject EntityManagerInterface with ignore-on-invalid so the container boots without doctrine/orm.', $coreService),
            );
        }
    }

    private function loadBundle(array $config = [], bool $withEntityManager = true): ContainerBuilder
    {
        $container = $this->newContainer($withEntityManager);
        $bundle = new LumineAdminBundle();
        $bundle->build($container);
        $bundle->getContainerExtension()?->load([$config], $container);

        return $container;
    }

    private function newContainer(bool $withEntityManager = true): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', true);
        $container->setParameter('kernel.project_dir', \dirname(__DIR__, 2) . '/app');
        $container->setParameter('kernel.build_dir', \dirname(__DIR__, 2) . '/app/var/cache/test');
        $container->setParameter('kernel.cache_dir', \dirname(__DIR__, 2) . '/app/var/cache/test');
        $container->setParameter('kernel.logs_dir', \dirname(__DIR__, 2) . '/app/var/log');
        // BKL-264: omitted for the boot-without-doctrine scenario.
        if ($withEntityManager) {
            $container->register(EntityManagerInterface::class)->setSynthetic(true);
        }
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
