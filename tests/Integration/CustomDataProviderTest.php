<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Component\ResourceListComponent;
use Sensiolabs\LumineAdminBundle\Controller\AdminController;
use Sensiolabs\LumineAdminBundle\Controller\InlineCreateController;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Comparison;
use Sensiolabs\LumineAdminBundle\DataProvider\Criteria\Operator;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\DependencyInjection\Compiler\DataProviderPass;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\LumineAdminBundle;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationResolver;
use Sensiolabs\LumineAdminBundle\Service\ExportService;
use Sensiolabs\LumineAdminBundle\Service\ImportService;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataProvider;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface as DiContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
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

    // -------------------------------------------------------------------------
    // BKL-266 perimeter E — end-to-end proof that bundle services actually WORK
    // through DataProviderInterface with no EntityManager, not merely that the
    // container compiles. Units are constructed directly (no container/kernel);
    // records are seeded straight into InMemoryDataProvider via persist()+flush().
    //
    // Export and Import are proven at the service level (below). The shared
    // agnostic QUERY mechanism behind the list, global search, autocomplete and
    // export — production code builds a plain GenericDataQuery and the provider
    // EXECUTES it (filter by the neutral criteria, sort, paginate) — is proven by
    // testProviderExecutesPlainGenericDataQueryFilterSortAndPagination(). The
    // reference InMemoryDataProvider evaluates ANY GenericDataQuery via
    // InMemoryCriteriaEvaluator (the in-memory counterpart of DoctrineDataQuery's
    // DQL translation), so the type production actually passes is exercised — not
    // only the test-only InMemoryDataQuery subtype.
    // -------------------------------------------------------------------------

    public function testExportStreamsRecordsThroughProviderWithoutDoctrine(): void
    {
        $provider = new InMemoryDataProvider();
        $provider->persist(new CustomDataProviderTestRecord(1, 'Alice'));
        $provider->persist(new CustomDataProviderTestRecord(2, 'Bob'));
        $provider->persist(new CustomDataProviderTestRecord(3, 'Carol'));
        $provider->flush();

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $exportService = new ExportService($provider, new PropertyAccessor(), $translator);
        $fields = [TextField::make('name')];

        $response = $exportService->streamCsv(
            new GenericDataQuery(CustomDataProviderTestRecord::class),
            $fields,
            'records',
        );

        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        self::assertStringContainsString('Name', $csv, 'CSV must contain the translated header row (TextField auto-labels "name" as "Name").');
        self::assertStringContainsString('Alice', $csv);
        self::assertStringContainsString('Bob', $csv);
        self::assertStringContainsString('Carol', $csv);
        self::assertSame(4, substr_count($csv, "\n"), 'CSV must have exactly 1 header row + 3 data rows.');
    }

    public function testImportPersistsThroughProviderWithoutDoctrine(): void
    {
        $provider = new InMemoryDataProvider();

        $csvPath = sys_get_temp_dir() . '/' . uniqid('bkl266-import-', true) . '.csv';
        file_put_contents($csvPath, "name\nAlice\nBob\nCarol\n");

        try {
            $importAction = ImportAction::make()
                ->withColumns(['name'])
                ->withHandler(static function (array $row, DataProviderInterface $provider): ?string {
                    $record = new CustomDataProviderTestRecord(0, $row['name']);
                    $provider->persist($record);

                    return null;
                });

            $importService = new ImportService($provider);
            $results = $importService->processCsvImport($importAction, $csvPath);

            self::assertSame(3, $results['total']);
            self::assertSame(3, $results['success']);
            self::assertSame([], $results['errors']);

            $stored = iterator_to_array($provider->findCollection(new GenericDataQuery(CustomDataProviderTestRecord::class)));
            self::assertCount(3, $stored);
            self::assertSame(
                ['Alice', 'Bob', 'Carol'],
                array_map(static fn (CustomDataProviderTestRecord $r): string => $r->name, $stored),
            );
        } finally {
            unlink($csvPath);
        }
    }

    /**
     * Proves the shared ORM-agnostic query mechanism: production code (the list,
     * global search, autocomplete, export) builds a plain {@see GenericDataQuery}
     * — never the test-only InMemoryDataQuery subtype — and the provider EXECUTES
     * it: filtering by the neutral criteria, sorting, and paginating. This is E's
     * closing proof and a regression guard for the reference in-memory provider.
     */
    public function testProviderExecutesPlainGenericDataQueryFilterSortAndPagination(): void
    {
        $provider = new InMemoryDataProvider();
        foreach ([
            new CustomDataProviderTestRecord(1, 'Alice'),
            new CustomDataProviderTestRecord(2, 'Alan'),
            new CustomDataProviderTestRecord(3, 'Bob'),
            new CustomDataProviderTestRecord(4, 'Alex'),
        ] as $record) {
            $provider->persist($record);
        }
        $provider->flush();

        // Filter: names containing "al" (case-insensitive) => Alice, Alan, Alex.
        $filtered = (new GenericDataQuery(CustomDataProviderTestRecord::class))
            ->where(new Comparison('e.name', Operator::Contains, 'al'));

        self::assertSame(
            3,
            $provider->countCollection($filtered),
            'countCollection filters by the neutral criteria and ignores pagination.',
        );

        // Filter + sort by name DESC + first page of 2 => Alice, Alex.
        $firstPage = (new GenericDataQuery(CustomDataProviderTestRecord::class))
            ->where(new Comparison('e.name', Operator::Contains, 'al'));
        $firstPage->addSort('e.name', 'DESC');
        $firstPage->setPage(1, 2);

        self::assertSame(
            ['Alice', 'Alex'],
            $this->names($provider->findCollection($firstPage)),
            'findCollection filters, sorts DESC, and returns only the first page.',
        );

        // Second page => the remaining match, Alan.
        $secondPage = (new GenericDataQuery(CustomDataProviderTestRecord::class))
            ->where(new Comparison('e.name', Operator::Contains, 'al'));
        $secondPage->addSort('e.name', 'DESC');
        $secondPage->setPage(2, 2);

        self::assertSame(['Alan'], $this->names($provider->findCollection($secondPage)));
    }

    /**
     * BKL-267 — proves AutocompleteController's ORM-agnostic allowlist
     * (`array_filter($metadata->getFieldNames(), fn ($f) => $metadata->isTextSearchable($f))`)
     * accepts a text field and rejects int/bool/datetime fields, exactly like
     * the Doctrine path already does via `getTypeOfField()`. Exercises the
     * real InMemoryDataProvider + InMemoryResourceMetadata wiring rather than
     * a mock, so a regression in either would fail this test.
     */
    public function testAutocompleteAllowlistAcceptsTextFieldAndRejectsNonTextFields(): void
    {
        $provider = new InMemoryDataProvider();
        $provider->persist(new AutocompleteMixedTypeRecord(1, 'Alice', true, new \DateTimeImmutable(), 42));
        $provider->flush();

        // Same predicate as AutocompleteController's `else` (BKL-266/$em === null) branch.
        $metadata = $provider->getResourceMetadata(AutocompleteMixedTypeRecord::class);
        $allowedFields = array_values(array_filter(
            $metadata->getFieldNames(),
            static fn (string $f): bool => $metadata->isTextSearchable($f),
        ));

        self::assertSame(['name'], $allowedFields, 'Only the text field must pass the allowlist.');
        self::assertContains('name', $allowedFields);
        self::assertNotContains('id', $allowedFields, 'int field must be rejected.');
        self::assertNotContains('active', $allowedFields, 'bool field must be rejected.');
        self::assertNotContains('createdAt', $allowedFields, 'datetime field must be rejected.');
        self::assertNotContains('score', $allowedFields, 'int field must be rejected.');
    }

    /**
     * @param iterable<CustomDataProviderTestRecord> $records
     *
     * @return list<string>
     */
    private function names(iterable $records): array
    {
        return array_map(
            static fn (CustomDataProviderTestRecord $r): string => $r->name,
            iterator_to_array($records),
        );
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

/**
 * Local fixture record for the BKL-266 perimeter E tests above: a plain class
 * with public properties so InMemoryDataProvider::getResourceMetadata()
 * reflects them, stored/retrieved purely through DataProviderInterface.
 *
 * @internal
 */
final class CustomDataProviderTestRecord
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }
}

/**
 * Local fixture record mixing a text field with non-text scalar types, used
 * by the BKL-267 allowlist test above.
 *
 * @internal
 */
final class AutocompleteMixedTypeRecord
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $active,
        public \DateTimeImmutable $createdAt,
        public int $score,
    ) {
    }
}
