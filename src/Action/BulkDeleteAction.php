<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class BulkDeleteAction implements BulkActionInterface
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

    public function getName(): string { return 'bulk_delete'; }
    public function getLabel(): string { return 'bulk.delete_selection'; }
    public function getIcon(): string { return 'trash'; }
    public function getRequiredRole(): string|object|null { return $this->requiredRole; }

    public function execute(array $ids, DataProviderInterface $dataProvider, AbstractResource $resource): void
    {
        $class = $resource->getEntityClass();
        $softDeletable = $resource->isSoftDeletable();
        foreach ($ids as $id) {
            $entity = $dataProvider->findOne($class, $id);
            if ($entity === null) {
                continue;
            }
            if ($softDeletable) {
                $resource->softDelete($entity);
            } else {
                $dataProvider->remove($entity);
            }
        }
    }
}
