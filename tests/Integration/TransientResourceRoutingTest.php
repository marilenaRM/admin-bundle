<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadataFactory;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Component\ResourceListComponent;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\Doctrine\DoctrineDataQuery;
use Sensiolabs\LumineAdminBundle\DataProvider\GenericDataQuery;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Registry\ResourceRegistry;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * BKL-275 perimeter D — proves ResourceListComponent's per-resource routing
 * decision (shouldUseGenericQuery()): with an EntityManager PRESENT but the
 * resource's entity class reported as transient (non-Doctrine-mapped) by
 * EntityManagerInterface::getMetadataFactory()->isTransient(), the component
 * builds and executes a plain GenericDataQuery — never a DoctrineDataQuery.
 * The inverse (mapped entity, isTransient() false) takes the Doctrine
 * QueryBuilder path instead, asserted here via the spy provider receiving a
 * DoctrineDataQuery.
 *
 * Constructed directly (no kernel), mirroring CustomDataProviderTest's
 * direct-construction style: fake registry, fixture resources, a spy
 * DataProviderInterface capturing the query instances it receives.
 */
final class TransientResourceRoutingTest extends TestCase
{
    public function testTransientResourceWithEntityManagerPresentUsesGenericDataQuery(): void
    {
        $provider = new SpyDataProvider();
        $component = $this->buildComponent(new TransientRoutingResource(), $provider, transient: true);

        self::assertSame(0, $component->getTotal());

        self::assertNotEmpty($provider->countQueries);
        self::assertInstanceOf(GenericDataQuery::class, $provider->countQueries[0]);
        self::assertNotInstanceOf(DoctrineDataQuery::class, $provider->countQueries[0]);
    }

    public function testMappedEntityResourceWithEntityManagerPresentUsesDoctrineDataQuery(): void
    {
        $provider = new SpyDataProvider();
        $component = $this->buildComponent(new TransientRoutingResource(), $provider, transient: false);

        self::assertSame(0, $component->getTotal());

        self::assertNotEmpty($provider->countQueries);
        self::assertInstanceOf(DoctrineDataQuery::class, $provider->countQueries[0]);
    }

    private function buildComponent(AbstractResource $resource, SpyDataProvider $provider, bool $transient): ResourceListComponent
    {
        $registry = new ResourceRegistry([$resource]);
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);
        $resource->setSecurity($security);
        $resource->setDataProvider($provider);

        $metadataFactory = $this->createMock(ClassMetadataFactory::class);
        $metadataFactory->method('isTransient')->willReturn($transient);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getMetadataFactory')->willReturn($metadataFactory);

        if (!$transient) {
            $classMetadata = $this->createMock(\Doctrine\ORM\Mapping\ClassMetadata::class);
            $classMetadata->method('getSingleIdentifierFieldName')->willReturn('id');
            $em->method('getClassMetadata')->willReturn($classMetadata);

            // AbstractResource::findDataCollection() (the default
            // implementation, not overridden by this fixture) builds its
            // QueryBuilder via $em->getRepository(...)->createQueryBuilder('e')
            // — the repository must be mocked too, not just the EM.
            $qb = new \Doctrine\ORM\QueryBuilder($em);
            $qb->select('e')->from(TransientRoutingRecord::class, 'e');
            $repository = $this->createMock(\Doctrine\ORM\EntityRepository::class);
            $repository->method('createQueryBuilder')->willReturn($qb);
            $em->method('getRepository')->willReturn($repository);
        }

        $resource->setEntityManager($em);

        $component = new ResourceListComponent(
            $registry,
            $em,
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

    private function stubTranslator(): TranslatorInterface
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return $translator;
    }
}

/**
 * Fixture record: standing in for a transient DTO or a mapped entity
 * depending on the mocked isTransient() outcome — no Doctrine mapping is
 * actually read since getClassMetadata()/createQueryBuilder() are mocked.
 *
 * @internal
 */
final class TransientRoutingRecord
{
    public function __construct(
        public int $id = 0,
        public string $name = '',
    ) {
    }
}

/**
 * @internal
 */
final class TransientRoutingResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return TransientRoutingRecord::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([]);
    }
}

/**
 * Spy DataProviderInterface capturing every query instance it receives, so
 * assertions can distinguish GenericDataQuery from DoctrineDataQuery without
 * inspecting DQL/QueryBuilder internals.
 *
 * @internal
 */
final class SpyDataProvider implements DataProviderInterface
{
    /** @var list<DataQueryInterface> */
    public array $findQueries = [];

    /** @var list<DataQueryInterface> */
    public array $countQueries = [];

    public function findCollection(DataQueryInterface $query): iterable
    {
        $this->findQueries[] = $query;

        return [];
    }

    public function countCollection(DataQueryInterface $query): int
    {
        $this->countQueries[] = $query;

        return 0;
    }

    public function findOne(string $resourceClass, mixed $id): ?object
    {
        return null;
    }

    public function persist(object $record): void
    {
    }

    public function remove(object $record): void
    {
    }

    public function flush(): void
    {
    }

    public function getResourceMetadata(string $resourceClass): \Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface
    {
        return new class () implements \Sensiolabs\LumineAdminBundle\DataProvider\ResourceMetadataInterface {
            public function getFieldNames(): array
            {
                return ['id', 'name'];
            }

            public function getIdentifierFieldNames(): array
            {
                return ['id'];
            }

            public function getAssociationTargetClass(string $field): string
            {
                throw new \InvalidArgumentException(\sprintf('Field "%s" is not a mapped association.', $field));
            }

            public function isAssociation(string $field): bool
            {
                return false;
            }

            public function isNullable(string $field): bool
            {
                return false;
            }

            public function isTextSearchable(string $field): bool
            {
                return $field === 'name';
            }
        };
    }
}
