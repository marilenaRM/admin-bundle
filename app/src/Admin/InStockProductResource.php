<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Attribute\AsAdminResource;
use Maruf\AdminBundle\Field\FieldCollection;
use Maruf\AdminBundle\Field\TextField;
use Maruf\AdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Produits en stock', slug: 'product-instock', order: 3)]
final class InStockProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function findDataCollection(EntityManagerInterface $em): QueryBuilder
    {
        return $em->getRepository($this->getEntityClass())
            ->createQueryBuilder('e')
            ->andWhere('e.inStock = true');
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')->setLabel('Nom')->setSortable()->setSearchable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([]);
    }
}
