<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Resource;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Service\Attribute\Required;

abstract class AbstractResource
{
    private ?\Closure $badgeCallback = null;
    protected ?Security $security = null;

    public function __construct() {}

    #[Required]
    public function setSecurity(Security $security): void
    {
        $this->security = $security;
    }

    abstract public function getEntityClass(): string;
    abstract public function configureFields(): FieldCollection;
    abstract public function configureActions(): ActionCollection;

    public function canCreate(): bool|string
    {
        return true;
    }

    public function canEdit(): bool|string
    {
        return true;
    }

    public function canDelete(): bool|string
    {
        return true;
    }

    public function canShow(): bool|string
    {
        return true;
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make();
    }

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make();
    }

    public function configureRowActions(): RowActionCollection
    {
        return RowActionCollection::make();
    }

    public function findDataCollection(EntityManagerInterface $em): QueryBuilder
    {
        return $em->getRepository($this->getEntityClass())->createQueryBuilder('e');
    }

    public function findDataItem(EntityManagerInterface $em, int|string $id): ?object
    {
        return $em->getRepository($this->getEntityClass())->find($id);
    }

    protected function setBadge(callable $callback): self
    {
        $this->badgeCallback = $callback(...);

        return $this;
    }

    public function resolveBadge(EntityManagerInterface $em): int
    {
        if ($this->badgeCallback === null) {
            return 0;
        }

        try {
            return (int) ($this->badgeCallback)($em);
        } catch (\Throwable) {
            return 0;
        }
    }

    public function getLabel(): string
    {
        $attr = $this->readAttribute();
        if ($attr !== null && $attr->label !== '') {
            return $attr->label;
        }

        $shortName = (new \ReflectionClass($this))->getShortName();
        $name = preg_replace('/Resource$/', '', $shortName) ?? $shortName;
        return $name . 's';
    }

    public function getSlug(): string
    {
        $attr = $this->readAttribute();
        if ($attr !== null && $attr->slug !== '') {
            return $attr->slug;
        }

        $entityShortName = (new \ReflectionClass($this->getEntityClass()))->getShortName();
        return strtolower($entityShortName);
    }

    public function getIcon(): string
    {
        return $this->readAttribute()?->icon ?? 'squares-2x2';
    }

    public function getOrder(): int
    {
        return $this->readAttribute()?->order ?? 0;
    }

    private function readAttribute(): ?AsAdminResource
    {
        $attrs = (new \ReflectionClass($this))->getAttributes(AsAdminResource::class);
        return $attrs !== [] ? $attrs[0]->newInstance() : null;
    }
}
