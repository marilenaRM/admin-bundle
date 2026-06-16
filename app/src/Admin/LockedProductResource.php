<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'resource.locked_product.label', slug: 'product-locked', order: 99)]
final class LockedProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
        ]);
    }

    public function canCreate(): bool|string
    {
        return false;
    }

    public function canEdit(): bool|string
    {
        return $this->security?->isGranted('ROLE_SUPER_ADMIN') ?? false;
    }

    public function canShow(): bool|string
    {
        return false;
    }
}
