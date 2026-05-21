<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\EditAction;
use Maruf\AdminBundle\Attribute\AsAdminResource;
use Maruf\AdminBundle\Field\FieldCollection;
use Maruf\AdminBundle\Field\TextField;
use Maruf\AdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Produits vedettes', slug: 'product-featured', order: 4)]
final class FeaturedProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function findDataItem(EntityManagerInterface $em, int|string $id): ?object
    {
        $product = $em->getRepository($this->getEntityClass())->find($id);
        if (!$product instanceof Product || !$product->isInStock()) {
            return null;
        }

        return $product;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')->setLabel('Nom')->setSortable()->setSearchable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            EditAction::make(),
        ]);
    }
}
