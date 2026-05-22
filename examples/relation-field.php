<?php

/**
 * RelationField — ManyToOne relationship in the admin.
 *
 * Use RelationField::forEntity() (not ::new()) to configure ManyToOne fields.
 * The third argument is the property used as the dropdown label.
 * A Closure is accepted for composite labels.
 */

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Category;
use App\Entity\Product;
use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\CreateAction;
use Maruf\AdminBundle\Action\DeleteAction;
use Maruf\AdminBundle\Action\EditAction;
use Maruf\AdminBundle\Attribute\AsAdminResource;
use Maruf\AdminBundle\Field\BooleanField;
use Maruf\AdminBundle\Field\FieldCollection;
use Maruf\AdminBundle\Field\NumberField;
use Maruf\AdminBundle\Field\RelationField;
use Maruf\AdminBundle\Field\TextField;
use Maruf\AdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Products', icon: 'shopping-bag', order: 2)]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')->setSortable()->setSearchable(),
            NumberField::new('price')->setLabel('Price (€)'),
            BooleanField::new('inStock')->setLabel('In stock'),

            // ManyToOne: Product → Category
            // Third arg is the property shown in the dropdown and list
            RelationField::forEntity('category', Category::class, 'name'),

            // With a Closure for composite label:
            // RelationField::forEntity('category', Category::class, fn(Category $c) => $c->getCode() . ' — ' . $c->getName()),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }
}
