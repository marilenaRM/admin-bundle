<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class BulkForceDeleteAction implements BulkActionInterface
{
    use ConditionalActionTrait;

    private string|object|null $requiredRole = null;

    private function __construct() {}

    public static function make(): static
    {
        return new static();
    }

    public function requireRole(string|object $role): static
    {
        $this->requiredRole = $role;
        return $this;
    }

    public function getName(): string { return 'bulk_force_delete'; }
    public function getLabel(): string { return 'bulk.force_delete_selection'; }
    public function getIcon(): string { return 'trash'; }
    public function getRequiredRole(): string|object|null { return $this->requiredRole; }

    public function execute(array $ids, DataProviderInterface $dataProvider, AbstractResource $resource): void
    {
        if (!$resource->isSoftDeletable()) {
            throw new \LogicException('ForceDelete requires a soft-deletable resource.');
        }
        $class = $resource->getEntityClass();
        foreach ($ids as $id) {
            $entity = $dataProvider->findOne($class, $id);
            if ($entity === null) {
                continue;
            }
            $dataProvider->remove($entity);
        }
    }
}
