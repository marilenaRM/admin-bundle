<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler\DataProviderPass;
use Sensiolabs\LumineAdminBundle\LumineAdminBundle;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ContainerBuilder;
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

    private function loadBundle(array $config = []): ContainerBuilder
    {
        $container = $this->newContainer();
        $bundle = new LumineAdminBundle();
        $bundle->build($container);
        $bundle->getContainerExtension()?->load([$config], $container);

        return $container;
    }

    private function newContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', true);
        $container->setParameter('kernel.project_dir', \dirname(__DIR__, 2) . '/app');
        $container->setParameter('kernel.build_dir', \dirname(__DIR__, 2) . '/app/var/cache/test');
        $container->setParameter('kernel.cache_dir', \dirname(__DIR__, 2) . '/app/var/cache/test');
        $container->setParameter('kernel.logs_dir', \dirname(__DIR__, 2) . '/app/var/log');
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

/**
 * Minimal in-memory DataProviderInterface implementation for DI integration tests.
 *
 * @internal
 */
final class InMemoryDataProvider implements DataProviderInterface
{
    /** @var array<string, list<object>> */
    private array $store = [];

    /** @var list<object> */
    private array $pending = [];

    /** @var list<object> */
    private array $removed = [];

    public function findCollection(DataQueryInterface $query): iterable
    {
        return $this->store[$query->getResourceClass()] ?? [];
    }

    public function countCollection(DataQueryInterface $query): int
    {
        return \count($this->store[$query->getResourceClass()] ?? []);
    }

    public function findOne(string $resourceClass, mixed $id): ?object
    {
        foreach ($this->store[$resourceClass] ?? [] as $record) {
            if (isset($record->id) && $record->id === $id) {
                return $record;
            }
        }

        return null;
    }

    public function persist(object $record): void
    {
        $this->pending[] = $record;
    }

    public function remove(object $record): void
    {
        $this->removed[] = $record;
    }

    public function flush(): void
    {
        foreach ($this->pending as $record) {
            $class = $record::class;
            $this->store[$class][] = $record;
        }

        foreach ($this->removed as $record) {
            $class = $record::class;
            $this->store[$class] = array_values(
                array_filter(
                    $this->store[$class] ?? [],
                    static fn (object $r): bool => $r !== $record,
                )
            );
        }

        $this->pending = [];
        $this->removed = [];
    }
}
