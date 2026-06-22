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

    protected bool $dedicatedPage = false;

    abstract public function configureFields(): FieldCollection;

    abstract public function configureActions(): ActionCollection;

    public function withDedicatedPage(): static
    {
        $clone = clone $this;
        $clone->dedicatedPage = true;

        return $clone;
    }

    public function hasDedicatedPage(): bool
    {
        return $this->dedicatedPage;
    }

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
