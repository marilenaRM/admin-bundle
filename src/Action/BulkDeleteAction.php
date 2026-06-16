<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class BulkDeleteAction implements BulkActionInterface
{
    private ?string $requiredRole = null;

    private function __construct() {}

    public static function make(): static
    {
        return new static();
    }

    public function requireRole(string $role): static
    {
        $this->requiredRole = $role;
        return $this;
    }

    public function getName(): string { return 'bulk_delete'; }
    public function getLabel(): string { return 'bulk.delete_selection'; }
    public function getIcon(): string { return 'trash'; }
    public function getRequiredRole(): ?string { return $this->requiredRole; }

    public function execute(array $ids, EntityManagerInterface $em, AbstractResource $resource): void
    {
        $class = $resource->getEntityClass();
        $softDeletable = $resource->isSoftDeletable();
        foreach ($ids as $id) {
            $entity = $em->find($class, $id);
            if ($entity === null) {
                continue;
            }
            if (!$resource->canDeleteRecord($entity)) {
                continue;
            }
            if ($softDeletable) {
                $resource->softDelete($entity);
            } else {
                $em->remove($entity);
            }
        }
    }
}
