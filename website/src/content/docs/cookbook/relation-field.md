---
title: Relation fields
description: ManyToOne, ManyToMany, and OneToMany fields in the admin.
---

## ManyToOne

```php
use Sensiolabs\LumineAdminBundle\Field\RelationField;

// Third argument: property used as dropdown label
RelationField::forEntity('category', Category::class, 'name')

// Or a Closure for a composite label:
RelationField::forEntity('category', Category::class, fn (Category $c) => $c->getCode() . ' — ' . $c->getName())
```

Full resource example:

```php
#[AsAdminResource(label: 'Products', icon: 'shopping-bag', order: 2)]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string { return Product::class; }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name')->setSortable()->setSearchable(),
            NumberField::make('price')->setLabel('Price (€)'),
            BooleanField::make('inStock')->setLabel('In stock'),
            RelationField::forEntity('category', Category::class, 'name'),
        ]);
    }
}
```

## ManyToMany

Add `->multiple()` to render as comma-separated badges on index and a multi-select on the form:

```php
RelationField::forEntity('tags', Tag::class, 'name')
    ->multiple()
```

## OneToMany (read-only)

Displays a read-only embedded table on the detail view:

```php
RelationField::forEntity('comments', Comment::class, 'content')
    ->readOnly()
    ->onlyOnDetail()
```
