<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Relation;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Symfony\Component\Security\Core\User\UserInterface;

abstract class AbstractRelationManager
{
    protected string $relationship = '';

    abstract public function configureFields(): FieldCollection;

    abstract public function configureActions(): ActionCollection;

    public function getRelationship(): string
    {
        return $this->relationship;
    }

    public function getLabel(): string
    {
        return ucfirst($this->relationship);
    }

    public function initializeNewEntity(object $entity, object $parentEntity, ?UserInterface $user): void
    {
    }

    public function getRelatedEntityClass(EntityManagerInterface $em, object $parentEntity): string
    {
        return $em->getClassMetadata($parentEntity::class)->getAssociationTargetClass($this->relationship);
    }
}
