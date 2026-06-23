<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\SoftDelete\SoftDeletableInterface;
use PHPUnit\Framework\TestCase;

final class AbstractResourceTest extends TestCase
{
    private function resourceWithAttribute(AsAdminResource $attr): AbstractResource
    {
        return new class($attr) extends AbstractResource {
            public function __construct(private readonly AsAdminResource $overrideAttr) {}
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
            private function readAttribute(): ?AsAdminResource { return $this->overrideAttr; }
        };
    }

    private function bareResource(): AbstractResource
    {
        return new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
    }

    public function testGetLabelFallbackFromClassName(): void
    {
        $resource = $this->bareResource();
        self::assertStringEndsWith('s', $resource->getLabel());
    }

    public function testGetSlugFallbackFromEntityClass(): void
    {
        $resource = $this->bareResource();
        self::assertSame('stdclass', $resource->getSlug());
    }

    public function testGetIconDefaultWithoutAttribute(): void
    {
        $resource = $this->bareResource();
        self::assertSame('squares-2x2', $resource->getIcon());
    }

    public function testGetOrderDefaultWithoutAttribute(): void
    {
        $resource = $this->bareResource();
        self::assertSame(0, $resource->getOrder());
    }

    public function testGetPerPageDefaultWithoutAttribute(): void
    {
        $resource = $this->bareResource();
        self::assertSame(15, $resource->getPerPage());
    }

    public function testGetPerPageFromAttribute(): void
    {
        $resource = new AttributePaginatedResource();
        self::assertSame(25, $resource->getPerPage());
    }

    public function testGetPerPageCanBeOverridden(): void
    {
        $resource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
            public function getPerPage(): int { return 50; }
        };

        self::assertSame(50, $resource->getPerPage());
    }

    public function testGetPerPageRejectsInvalidAttributeValue(): void
    {
        $resource = new InvalidAttributePaginatedResource();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must configure a positive per-page value');

        $resource->getPerPage();
    }

    public function testGetEntityLabelUsesStringRepresentation(): void
    {
        $resource = $this->bareResource();
        $entity = new class {
            public function __toString(): string
            {
                return 'Displayed record';
            }
        };

        self::assertSame('Displayed record', $resource->getEntityLabel($entity));
    }

    public function testGetEntityLabelUsesCommonBusinessGetter(): void
    {
        $resource = $this->bareResource();
        $entity = new class {
            public function getName(): string
            {
                return 'Media cover';
            }
        };

        self::assertSame('Media cover', $resource->getEntityLabel($entity));
    }

    public function testGetEntityLabelIgnoresBlankCommonBusinessGetter(): void
    {
        $resource = $this->bareResource();
        $entity = new class {
            public function getId(): int
            {
                return 42;
            }

            public function getName(): string
            {
                return ' ';
            }
        };

        self::assertSame('#42', $resource->getEntityLabel($entity));
    }

    public function testGetEntityLabelFallsBackToIdentifier(): void
    {
        $resource = $this->bareResource();
        $entity = new class {
            public function getId(): int
            {
                return 42;
            }
        };

        self::assertSame('#42', $resource->getEntityLabel($entity));
    }

    public function testResolveBadgeReturnsZeroWithoutCallback(): void
    {
        $resource = $this->bareResource();
        $em = $this->createMock(EntityManagerInterface::class);

        self::assertSame(0, $resource->resolveBadge($em));
    }

    public function testResolveBadgeCallsCallbackAndReturnsCount(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $resource = new class extends AbstractResource {
            public function __construct() { parent::__construct(); $this->setBadge(fn () => 7); }
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        self::assertSame(7, $resource->resolveBadge($em));
    }

    public function testSetBadgeReturnsSelf(): void
    {
        $captured = null;
        $resource = new class($captured) extends AbstractResource {
            public function __construct(mixed &$ref) { parent::__construct(); $ref = $this->setBadge(fn () => 0); }
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        self::assertSame($resource, $captured);
    }

    public function testResolveBadgeReturnsFallbackZeroOnException(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $resource = new class extends AbstractResource {
            public function __construct() { parent::__construct(); $this->setBadge(fn () => throw new \RuntimeException('db down')); }
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        self::assertSame(0, $resource->resolveBadge($em));
    }

    public function testIsSoftDeletableReturnsFalseWhenDeletedAtIsString(): void
    {
        $entityClass = new class { public string $deletedAt = ''; };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertFalse($resource->isSoftDeletable());
    }

    public function testIsSoftDeletableReturnsFalseWhenDeletedAtIsInt(): void
    {
        $entityClass = new class { public int $deletedAt = 0; };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertFalse($resource->isSoftDeletable());
    }

    public function testIsSoftDeletableReturnsFalseWhenDeletedAtIsBool(): void
    {
        $entityClass = new class { public bool $deletedAt = false; };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertFalse($resource->isSoftDeletable());
    }

    public function testIsSoftDeletableReturnsTrueWhenDeletedAtIsNullableDateTimeImmutable(): void
    {
        $entityClass = new class { public ?\DateTimeImmutable $deletedAt = null; };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertTrue($resource->isSoftDeletable());
    }

    public function testIsSoftDeletableReturnsTrueWhenDeletedAtIsNullableDateTimeInterface(): void
    {
        $entityClass = new class { public ?\DateTimeInterface $deletedAt = null; };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertTrue($resource->isSoftDeletable());
    }

    public function testIsSoftDeletableReturnsFalseWhenDeletedAtIsNonNullableDateTimeImmutable(): void
    {
        $entityClass = new class { public \DateTimeImmutable $deletedAt; public function __construct() { $this->deletedAt = new \DateTimeImmutable(); } };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertFalse($resource->isSoftDeletable());
    }

    public function testIsSoftDeletableReturnsTrueWhenEntityImplementsSoftDeletableInterface(): void
    {
        $entityClass = new class implements SoftDeletableInterface {
            private ?\DateTimeImmutable $deletedAt = null;
            public function getDeletedAt(): ?\DateTimeImmutable { return $this->deletedAt; }
            public function setDeletedAt(?\DateTimeImmutable $deletedAt): static { $this->deletedAt = $deletedAt; return $this; }
        };
        $fqcn = get_class($entityClass);
        $resource = new class($fqcn) extends AbstractResource {
            public function __construct(private readonly string $entityFqcn) { parent::__construct(); }
            public function getEntityClass(): string { return $this->entityFqcn; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };
        self::assertTrue($resource->isSoftDeletable());
    }

    public function testConfigureFormOptionsReturnsEmptyArrayByDefault(): void
    {
        $resource = $this->bareResource();

        self::assertSame([], $resource->configureFormOptions('create'));
        self::assertSame([], $resource->configureFormOptions('edit'));
        self::assertSame([], $resource->configureFormOptions('modal_create'));
        self::assertSame([], $resource->configureFormOptions('modal_edit'));
    }

    public function testConfigureFormOptionsCanBeOverriddenPerOperation(): void
    {
        $resource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }

            public function configureFormOptions(string $operation): array
            {
                return match ($operation) {
                    'create' => ['validation_groups' => ['Default', 'create']],
                    'edit'   => ['validation_groups' => ['Default', 'edit']],
                    default  => [],
                };
            }
        };

        self::assertSame(['validation_groups' => ['Default', 'create']], $resource->configureFormOptions('create'));
        self::assertSame(['validation_groups' => ['Default', 'edit']], $resource->configureFormOptions('edit'));
        self::assertSame([], $resource->configureFormOptions('modal_create'));
    }

    public function testConfigureFormOptionsCanReturnArbitraryFormOptions(): void
    {
        $resource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }

            public function configureFormOptions(string $operation): array
            {
                return ['attr' => ['data-controller' => 'my-form']];
            }
        };

        self::assertSame(['attr' => ['data-controller' => 'my-form']], $resource->configureFormOptions('create'));
    }

    public function testBuildFilteredQueryBuilderThrowsLogicExceptionWhenNoRootAlias(): void
    {
        $qb = $this->createMock(\Doctrine\ORM\QueryBuilder::class);
        $qb->method('getRootAliases')->willReturn([]);

        $classMetadata = $this->createMock(\Doctrine\ORM\Mapping\ClassMetadata::class);
        $classMetadata->method('getSingleIdentifierFieldName')->willReturn('id');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($classMetadata);

        $resource = new class($qb) extends AbstractResource {
            public function __construct(private readonly \Doctrine\ORM\QueryBuilder $mockQb)
            {
                parent::__construct();
            }

            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }

            public function findDataCollection(EntityManagerInterface $em): \Doctrine\ORM\QueryBuilder
            {
                return $this->mockQb;
            }
        };

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('without any usable root alias');
        $resource->buildFilteredQueryBuilder($em, FieldCollection::make(), []);
    }
}

#[AsAdminResource(perPage: 25)]
final class AttributePaginatedResource extends AbstractResource
{
    public function getEntityClass(): string { return \stdClass::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

#[AsAdminResource(perPage: 0)]
final class InvalidAttributePaginatedResource extends AbstractResource
{
    public function getEntityClass(): string { return \stdClass::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}
