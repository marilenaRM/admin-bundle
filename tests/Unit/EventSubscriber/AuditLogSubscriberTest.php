<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Event\AfterCreate;
use Sensiolabs\LumineAdminBundle\Event\AfterDelete;
use Sensiolabs\LumineAdminBundle\Event\AfterUpdate;
use Sensiolabs\LumineAdminBundle\EventSubscriber\AuditLogSubscriber;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\User\UserInterface;

final class AuditLogSubscriberTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private Security&MockObject $security;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->security = $this->createMock(Security::class);
    }

    public function testGetSubscribedEventsRegistersAllThreeEvents(): void
    {
        $events = AuditLogSubscriber::getSubscribedEvents();

        self::assertArrayHasKey(AfterCreate::class, $events);
        self::assertArrayHasKey(AfterUpdate::class, $events);
        self::assertArrayHasKey(AfterDelete::class, $events);
    }

    public function testOnAfterCreatePersistsAuditLogEntry(): void
    {
        $entity = new \stdClass();
        $resource = $this->makeResource('product', \stdClass::class, '42');

        $user = $this->createMock(UserInterface::class);
        $user->method('getUserIdentifier')->willReturn('admin@test.com');
        $this->security->method('getUser')->willReturn($user);

        $persisted = null;
        $this->em->expects(self::once())->method('persist')->willReturnCallback(
            function (object $log) use (&$persisted): void {
                $persisted = $log;
            }
        );
        $this->em->expects(self::once())->method('flush');

        $subscriber = $this->makeSubscriber();
        $subscriber->onAfterCreate(new AfterCreate($entity, $resource));

        self::assertInstanceOf(TestAuditLog::class, $persisted);
        self::assertSame('create', $persisted->action);
        self::assertSame('product', $persisted->resource);
        self::assertSame(\stdClass::class, $persisted->entityClass);
        self::assertSame('42', $persisted->entityId);
        self::assertSame('admin@test.com', $persisted->user);
    }

    public function testOnAfterUpdatePersistsAuditLogWithUpdateAction(): void
    {
        $entity = new \stdClass();
        $resource = $this->makeResource('product', \stdClass::class, '7');

        $this->security->method('getUser')->willReturn(null);

        $persisted = null;
        $this->em->method('persist')->willReturnCallback(function (object $log) use (&$persisted): void {
            $persisted = $log;
        });
        $this->em->method('flush');

        $subscriber = $this->makeSubscriber();
        $subscriber->onAfterUpdate(new AfterUpdate($entity, $resource));

        self::assertInstanceOf(TestAuditLog::class, $persisted);
        self::assertSame('update', $persisted->action);
        self::assertNull($persisted->user);
    }

    public function testOnAfterDeletePersistsAuditLogWithDeleteAction(): void
    {
        $entity = new \stdClass();
        $resource = $this->makeResource('product', \stdClass::class, '3');

        $user = $this->createMock(UserInterface::class);
        $user->method('getUserIdentifier')->willReturn('editor@test.com');
        $this->security->method('getUser')->willReturn($user);

        $persisted = null;
        $this->em->method('persist')->willReturnCallback(function (object $log) use (&$persisted): void {
            $persisted = $log;
        });
        $this->em->method('flush');

        $subscriber = $this->makeSubscriber();
        $subscriber->onAfterDelete(new AfterDelete($entity, $resource));

        self::assertInstanceOf(TestAuditLog::class, $persisted);
        self::assertSame('delete', $persisted->action);
        self::assertSame('editor@test.com', $persisted->user);
    }

    public function testAnonymousUserResultsInNullUserField(): void
    {
        $entity = new \stdClass();
        $resource = $this->makeResource('article', \stdClass::class, '1');

        $this->security->method('getUser')->willReturn(null);

        $persisted = null;
        $this->em->method('persist')->willReturnCallback(function (object $log) use (&$persisted): void {
            $persisted = $log;
        });
        $this->em->method('flush');

        $subscriber = $this->makeSubscriber();
        $subscriber->onAfterCreate(new AfterCreate($entity, $resource));

        self::assertInstanceOf(TestAuditLog::class, $persisted);
        self::assertNull($persisted->user);
    }

    private function makeSubscriber(): AuditLogSubscriber
    {
        return new AuditLogSubscriber(
            $this->em,
            $this->security,
            TestAuditLog::class,
        );
    }

    private function makeResource(string $slug, string $entityClass, string $entityId): AbstractResource
    {
        return new class($slug, $entityClass, $entityId) extends AbstractResource {
            public function __construct(
                private readonly string $resourceSlug,
                private readonly string $entityClassName,
                private readonly string $id,
            ) {
                parent::__construct();
            }

            public function getEntityClass(): string
            {
                return $this->entityClassName;
            }

            public function getSlug(): string
            {
                return $this->resourceSlug;
            }

            public function getEntityIdentifier(object $entity): string|int
            {
                return $this->id;
            }

            public function configureFields(): FieldCollection
            {
                return FieldCollection::make();
            }

            public function configureActions(): ActionCollection
            {
                return ActionCollection::make();
            }
        };
    }
}

final class TestAuditLog
{
    public string $resource = '';
    public string $entityClass = '';
    public string $entityId = '';
    public string $action = '';
    public ?string $user = null;

    public function setResource(string $resource): static { $this->resource = $resource; return $this; }
    public function setEntityClass(string $entityClass): static { $this->entityClass = $entityClass; return $this; }
    public function setEntityId(string $entityId): static { $this->entityId = $entityId; return $this; }
    public function setAction(string $action): static { $this->action = $action; return $this; }
    public function setUser(?string $user): static { $this->user = $user; return $this; }
}
