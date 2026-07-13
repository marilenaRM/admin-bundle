<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use Psr\Container\ContainerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Component\ResourceListComponent;
use Sensiolabs\LumineAdminBundle\Controller\AdminController;
use Sensiolabs\LumineAdminBundle\Dashboard\DashboardRegistry;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FormSectionBuilder;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Infolist\InfolistRenderer;
use Sensiolabs\LumineAdminBundle\Navigation\NavigationResolver;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Service\ExportService;
use Sensiolabs\LumineAdminBundle\Service\ImportService;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\InMemoryDataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * BKL-268 pre-extraction characterization test.
 *
 * Pins the observable behavior of the two near-identical neutral
 * GenericDataQuery-building blocks — ResourceListComponent::buildGenericDataQuery()
 * (private) and the `$em === null` branch inline in AdminController::export() —
 * BEFORE they are collapsed into a single AbstractResource::buildGenericDataQuery()
 * extraction (review-debt BKL-266, finding 3). Both branches are exercised through
 * the real InMemoryDataProvider/InMemoryCriteriaEvaluator (production's
 * GenericDataQuery type, not a test-only subtype — see BKL-266's
 * testProviderExecutesPlainGenericDataQueryFilterSortAndPagination), covering:
 * the soft-delete IsNull guard, an OR/Contains free-text search across two
 * fields, a filter applied via FilterInterface::apply(), and sort resolution.
 *
 * If the extraction changes behavior, these tests must fail first.
 */
final class BuildGenericDataQueryCharacterizationTest extends TestCase
{
    public function testListComponentAppliesSoftDeleteGuardByDefault(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => new \DateTimeImmutable()],
        ]);

        $component = $this->buildListComponent($provider);

        self::assertSame(['Alpha'], $this->pageEntityNames($component));
        self::assertSame(1, $component->getTotal());
    }

    public function testListComponentShowDeletedIncludesSoftDeletedRecords(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => new \DateTimeImmutable()],
        ]);

        $component = $this->buildListComponent($provider);
        $component->showDeleted = true;

        self::assertSame(['Beta', 'Alpha'], $this->pageEntityNames($component));
        self::assertSame(2, $component->getTotal());
    }

    public function testListComponentSearchIsOredAcrossSearchableFields(): void
    {
        // "al" matches Alpha via `name` and Gamma via `sku` ("CAL-1") — proves
        // the search Comparisons are combined with Combinator::Or, not And.
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => null],
            ['id' => 3, 'name' => 'Gamma', 'sku' => 'CAL-1', 'deletedAt' => null],
        ]);

        $component = $this->buildListComponent($provider);
        $component->q = 'al';

        self::assertSame(['Gamma', 'Alpha'], $this->pageEntityNames($component));
    }

    public function testListComponentAppliesConfiguredFilter(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => null],
        ]);

        $component = $this->buildListComponent($provider);
        $component->filters = ['name' => 'Beta'];

        self::assertSame(['Beta'], $this->pageEntityNames($component));
    }

    public function testListComponentSortsByRequestedFieldAndDirection(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Zebra', 'sku' => 'Z1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Apple', 'sku' => 'A1', 'deletedAt' => null],
        ]);

        $component = $this->buildListComponent($provider);
        $component->sort = 'name';
        $component->dir = 'ASC';

        self::assertSame(['Apple', 'Zebra'], $this->pageEntityNames($component));
    }

    public function testListComponentDefaultsToIdDescendingWithoutExplicitSort(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => null],
        ]);

        $component = $this->buildListComponent($provider);

        self::assertSame(['Beta', 'Alpha'], $this->pageEntityNames($component));
    }

    public function testExportBranchAppliesSoftDeleteGuardByDefault(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => new \DateTimeImmutable()],
        ]);

        $csv = $this->exportCsv($provider, '/admin/export');

        self::assertStringContainsString('Alpha', $csv);
        self::assertStringNotContainsString('Beta', $csv);
    }

    public function testExportBranchShowDeletedIncludesSoftDeletedRecords(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => new \DateTimeImmutable()],
        ]);

        $csv = $this->exportCsv($provider, '/admin/export?showDeleted=1');

        self::assertStringContainsString('Alpha', $csv);
        self::assertStringContainsString('Beta', $csv);
    }

    public function testExportBranchSearchIsOredAcrossSearchableFields(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => null],
            ['id' => 3, 'name' => 'Gamma', 'sku' => 'CAL-1', 'deletedAt' => null],
        ]);

        $csv = $this->exportCsv($provider, '/admin/export?q=al');

        self::assertStringContainsString('Alpha', $csv);
        self::assertStringContainsString('Gamma', $csv);
        self::assertStringNotContainsString('Beta', $csv);
    }

    public function testExportBranchAppliesConfiguredFilter(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => null],
        ]);

        $csv = $this->exportCsv($provider, '/admin/export?' . http_build_query(['filters' => ['name' => 'Beta']]));

        self::assertStringContainsString('Beta', $csv);
        self::assertStringNotContainsString('Alpha', $csv);
    }

    public function testExportBranchSortsByRequestedFieldAndDirection(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Zebra', 'sku' => 'Z1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Apple', 'sku' => 'A1', 'deletedAt' => null],
        ]);

        $csv = $this->exportCsv($provider, '/admin/export?sort=name&dir=ASC');

        self::assertLessThan(strpos($csv, 'Zebra'), strpos($csv, 'Apple'));
    }

    public function testExportBranchDefaultsToIdDescendingWithoutExplicitSort(): void
    {
        $provider = $this->seededProvider([
            ['id' => 1, 'name' => 'Alpha', 'sku' => 'A1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Beta', 'sku' => 'B1', 'deletedAt' => null],
        ]);

        $csv = $this->exportCsv($provider, '/admin/export');

        self::assertLessThan(strpos($csv, 'Alpha'), strpos($csv, 'Beta'));
    }

    /**
     * Same criteria (soft-delete + search + filter + sort combined) exercised
     * through both branches must agree — the redundancy this ticket removes.
     */
    public function testBothBranchesAgreeOnTheSameCombinedCriteria(): void
    {
        $records = [
            ['id' => 1, 'name' => 'Alpha Widget', 'sku' => 'AW1', 'deletedAt' => null],
            ['id' => 2, 'name' => 'Alpha Gadget', 'sku' => 'AG1', 'deletedAt' => null],
            ['id' => 3, 'name' => 'Beta Widget', 'sku' => 'BW1', 'deletedAt' => null],
            ['id' => 4, 'name' => 'Alpha Deleted', 'sku' => 'AD1', 'deletedAt' => new \DateTimeImmutable()],
        ];

        $listProvider = $this->seededProvider($records);
        $component = $this->buildListComponent($listProvider);
        $component->q = 'alpha';
        $component->sort = 'name';
        $component->dir = 'ASC';

        $exportProvider = $this->seededProvider($records);
        $csv = $this->exportCsv($exportProvider, '/admin/export?q=alpha&sort=name&dir=ASC');

        $listNames = $this->pageEntityNames($component);
        self::assertSame(['Alpha Gadget', 'Alpha Widget'], $listNames);
        self::assertLessThan(strpos($csv, 'Alpha Widget'), strpos($csv, 'Alpha Gadget'));
        self::assertStringNotContainsString('Beta Widget', $csv);
        self::assertStringNotContainsString('Alpha Deleted', $csv);
    }

    // -------------------------------------------------------------------------
    // Fixtures & wiring helpers
    // -------------------------------------------------------------------------

    /** @param list<array{id: int, name: string, sku: string, deletedAt: ?\DateTimeImmutable}> $rows */
    private function seededProvider(array $rows): InMemoryDataProvider
    {
        $provider = new InMemoryDataProvider();
        foreach ($rows as $row) {
            $provider->persist(new CharacterizationRecord($row['id'], $row['name'], $row['sku'], $row['deletedAt']));
        }
        $provider->flush();

        return $provider;
    }

    /**
     * getPageEntities() is private — invoked reflectively, same pattern as
     * AdminControllerBadgeCacheTest/AdminControllerDenyUnauthorizedActionTest,
     * to observe the page result without driving the full row-rendering
     * pipeline (row actions, URL generation) that getRows() layers on top.
     *
     * @return list<string>
     */
    private function pageEntityNames(ResourceListComponent $component): array
    {
        $method = new \ReflectionMethod($component, 'getPageEntities');
        /** @var list<CharacterizationRecord> $entities */
        $entities = $method->invoke($component);

        return array_map(static fn (CharacterizationRecord $r): string => $r->name, $entities);
    }

    private function characterizationResource(): AbstractResource
    {
        return new class extends AbstractResource {
            public function getEntityClass(): string
            {
                return CharacterizationRecord::class;
            }

            public function configureFields(): FieldCollection
            {
                return FieldCollection::make([
                    TextField::make('name')->setSearchable()->setSortable(),
                    TextField::make('sku')->setSearchable(),
                ]);
            }

            public function configureActions(): ActionCollection
            {
                return ActionCollection::make([
                    ExportAction::make(),
                ]);
            }

            public function configureFilters(): FilterCollection
            {
                return FilterCollection::make([
                    TextFilter::make('name'),
                ]);
            }
        };
    }

    private function buildListComponent(DataProviderInterface $provider): ResourceListComponent
    {
        $resource = $this->characterizationResource();
        $registry = new ResourceRegistry([$resource]);
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);
        $resource->setSecurity($security);

        $component = new ResourceListComponent(
            $registry,
            null,
            $provider,
            new PropertyAccessor(),
            $this->createStub(UrlGeneratorInterface::class),
            $security,
            $this->stubTranslator(),
            ['guard_role' => 'ROLE_ADMIN'],
        );
        $component->resourceSlug = $resource->getSlug();

        return $component;
    }

    private function exportCsv(DataProviderInterface $provider, string $uri): string
    {
        $resource = $this->characterizationResource();
        $registry = new ResourceRegistry([$resource]);
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);
        $resource->setSecurity($security);
        $translator = $this->stubTranslator();

        $controller = new AdminController(
            $registry,
            new DashboardRegistry([]),
            null,
            $provider,
            new PropertyAccessor(),
            $translator,
            $security,
            ['guard_role' => 'ROLE_ADMIN'],
            \dirname(__DIR__, 2) . '/app',
            $this->createMock(EventDispatcherInterface::class),
            ['enabled' => true, 'create' => true, 'update' => true, 'delete' => true],
            new AdminPageRegistry([]),
            new ExportService($provider, new PropertyAccessor(), $translator),
            new ImportService($provider),
            new NavigationResolver(new DashboardRegistry([]), $registry, null, new AdminPageRegistry([]), $security, $this->createStub(UrlGeneratorInterface::class)),
            new FormSectionBuilder($security),
            new InfolistRenderer(new PropertyAccessor()),
            $this->createMock(ContainerInterface::class),
        );
        $controller->setContainer($this->minimalContainer());

        $response = $controller->export($resource->getSlug(), Request::create($uri));

        ob_start();
        $response->sendContent();

        return ob_get_clean();
    }

    /**
     * Minimal PSR-11 container satisfying AbstractController::denyAccessUnlessGranted()
     * (the only AbstractController security helper export() reaches, since
     * ExportAction::make() leaves getRequiredRole() null and resource-level
     * permission checks route through the injected Security service instead).
     */
    private function minimalContainer(): ContainerInterface
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn(true);

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturnCallback(
            static fn (string $id): bool => $id === 'security.authorization_checker',
        );
        $container->method('get')->willReturnCallback(
            static fn (string $id): object => match ($id) {
                'security.authorization_checker' => $authorizationChecker,
                default => throw new \LogicException(sprintf('Unexpected service "%s" requested from the minimal test container.', $id)),
            },
        );

        return $container;
    }

    private function stubTranslator(): TranslatorInterface
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return $translator;
    }
}

/**
 * Local fixture record: a plain class with public properties, stored/retrieved
 * purely through DataProviderInterface (no Doctrine mapping needed).
 *
 * @internal
 */
final class CharacterizationRecord
{
    public function __construct(
        public int $id,
        public string $name,
        public string $sku,
        public ?\DateTimeImmutable $deletedAt,
    ) {
    }
}
