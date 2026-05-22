<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Tests\Fixtures\Admin;

use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\CreateAction;
use Maruf\AdminBundle\Action\DeleteAction;
use Maruf\AdminBundle\Action\EditAction;
use Maruf\AdminBundle\Action\ShowAction;
use Maruf\AdminBundle\Attribute\AsAdminResource;
use Maruf\AdminBundle\Field\BooleanField;
use Maruf\AdminBundle\Field\DateTimeField;
use Maruf\AdminBundle\Field\FieldCollection;
use Maruf\AdminBundle\Field\NumberField;
use Maruf\AdminBundle\Field\TextField;
use Maruf\AdminBundle\Resource\AbstractResource;
use Maruf\AdminBundle\Tests\Fixtures\Entity\Product;

#[AsAdminResource(label: 'Produits', icon: 'shopping-bag', order: 2)]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')
                ->setLabel('Nom du produit')
                ->setSortable()
                ->setSearchable(),
            NumberField::new('price')
                ->setLabel('Prix (€)')
                ->setSortable(),
            TextField::new('description')
                ->setLabel('Description')
                ->hideOnIndex(),
            BooleanField::new('inStock')
                ->setLabel('En stock'),
            DateTimeField::new('createdAt')
                ->setLabel('Créé le')
                ->setSortable()
                ->hideOnForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }
}
