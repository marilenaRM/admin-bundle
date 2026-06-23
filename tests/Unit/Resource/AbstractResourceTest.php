<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Resource;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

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

    public function testGetPluralLabelCorrectlyInflectsYSuffix(): void
    {
        $resource = new CategoryResource();
        self::assertSame('Categories', $resource->getPluralLabel());
    }

    public function testGetPluralLabelCorrectlyInflectsCompany(): void
    {
        $resource = new CompanyResource();
        self::assertSame('Companies', $resource->getPluralLabel());
    }

    public function testGetLabelDelegatesToGetPluralLabel(): void
    {
        $resource = new CategoryResource();
        self::assertSame($resource->getPluralLabel(), $resource->getLabel());
    }

    public function testGetPluralLabelCanBeOverriddenBySubclass(): void
    {
        $resource = new class extends AbstractResource {
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
            public function getPluralLabel(): string { return 'People'; }
        };

        self::assertSame('People', $resource->getPluralLabel());
        self::assertSame('People', $resource->getLabel());
    }

    public function testGetPluralLabelUsesAttributePluralLabelWhenSet(): void
    {
        $resource = new ExplicitPluralLabelResource();
        self::assertSame('Custom People', $resource->getPluralLabel());
    }

    public function testGetPluralLabelFallsBackToAttributeLabelWhenPluralLabelAbsent(): void
    {
        $resource = new AttributeLabelOnlyResource();
        self::assertSame('My Items', $resource->getPluralLabel());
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

    public function testResolveBadgeLogsWarningOnException(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $exception = new \RuntimeException('db down');

        $resource = new class($exception) extends AbstractResource {
            public function __construct(\Throwable $ex)
            {
                parent::__construct();
                $this->setBadge(fn () => throw $ex);
            }

            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('warning')
            ->with(
                self::stringContains('resolveBadge()'),
                self::callback(fn (array $ctx) => $ctx['exception'] === $exception && str_contains($ctx['message'], 'db down')),
            );

        $resource->setLogger($logger);

        self::assertSame(0, $resource->resolveBadge($em));
    }

    public function testResolveBadgeSilentWithoutLoggerOnException(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $resource = new class extends AbstractResource {
            public function __construct() { parent::__construct(); $this->setBadge(fn () => throw new \RuntimeException('db down')); }
            public function getEntityClass(): string { return \stdClass::class; }
            public function configureFields(): FieldCollection { return FieldCollection::make(); }
            public function configureActions(): ActionCollection { return ActionCollection::make(); }
        };

        // No logger set — must not throw
        self::assertSame(0, $resource->resolveBadge($em));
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

final class CategoryResource extends AbstractResource
{
    public function getEntityClass(): string { return \stdClass::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

final class CompanyResource extends AbstractResource
{
    public function getEntityClass(): string { return \stdClass::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

#[AsAdminResource(pluralLabel: 'Custom People')]
final class ExplicitPluralLabelResource extends AbstractResource
{
    public function getEntityClass(): string { return \stdClass::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}

#[AsAdminResource(label: 'My Items')]
final class AttributeLabelOnlyResource extends AbstractResource
{
    public function getEntityClass(): string { return \stdClass::class; }
    public function configureFields(): FieldCollection { return FieldCollection::make(); }
    public function configureActions(): ActionCollection { return ActionCollection::make(); }
}
