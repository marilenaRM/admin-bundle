<?php

/**
 * RelationField — ManyToOne relationship in the admin.
 *
 * Use RelationField::forEntity() (not ::make()) to configure ManyToOne fields.
 * The third argument is the property used as the dropdown label.
 * A Closure is accepted for composite labels.
 */

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Category;
use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\RelationField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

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
            TextField::make('name')->setSortable()->setSearchable(),
            NumberField::make('price')->setLabel('Price (€)'),
            BooleanField::make('inStock')->setLabel('In stock'),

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
