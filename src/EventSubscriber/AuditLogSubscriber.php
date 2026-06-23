<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Event\AfterCreate;
use Sensiolabs\LumineAdminBundle\Event\AfterDelete;
use Sensiolabs\LumineAdminBundle\Event\AfterUpdate;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class AuditLogSubscriber implements EventSubscriberInterface
{
    /**
     * @param class-string $auditLogEntityClass
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
        private readonly string $auditLogEntityClass,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            AfterCreate::class => 'onAfterCreate',
            AfterUpdate::class => 'onAfterUpdate',
            AfterDelete::class => 'onAfterDelete',
        ];
    }

    public function onAfterCreate(AfterCreate $event): void
    {
        $this->log($event->entity, $event->resource, 'create');
    }

    public function onAfterUpdate(AfterUpdate $event): void
    {
        $this->log($event->entity, $event->resource, 'update');
    }

    public function onAfterDelete(AfterDelete $event): void
    {
        $this->log($event->entity, $event->resource, 'delete');
    }

    private function log(object $entity, AbstractResource $resource, string $action): void
    {
        $entityId = '';
        try {
            $entityId = (string) $resource->getEntityIdentifier($entity);
        } catch (\LogicException) {
            // entity has no ID (e.g. already deleted), use class only
        }

        $user = $this->security->getUser()?->getUserIdentifier();

        $auditLog = new ($this->auditLogEntityClass)();
        $auditLog->setResource($resource->getSlug());
        $auditLog->setEntityClass($entity::class);
        $auditLog->setEntityId($entityId);
        $auditLog->setAction($action);
        $auditLog->setUser($user);

        $this->em->persist($auditLog);
        $this->em->flush();
    }
}
