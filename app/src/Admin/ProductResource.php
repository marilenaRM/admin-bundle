<?php

declare(strict_types=1);

namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\RelationField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use App\Entity\Product;
use App\Entity\Category;

#[AsAdminResource(label: 'Products')]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name'),
            NumberField::new('price'),
            NumberField::new('originalPrice'),
            NumberField::new('discountPercent'),
            TextareaField::new('description'),
            TextField::new('coverImage'),
            BooleanField::new('inStock'),
            DateTimeField::new('createdAt')->hideOnForm(),
            TextareaField::new('mediaFiles'),
            RelationField::forEntity('category', Category::class),
        ]);
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            TextFilter::new('name'),
            NumberRangeFilter::new('price'),
            NumberRangeFilter::new('originalPrice'),
            NumberRangeFilter::new('discountPercent'),
            TextFilter::new('coverImage'),
            BooleanFilter::new('inStock'),
            DateRangeFilter::new('createdAt'),
            EntityFilter::new('category'),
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

    public function canCreate(): bool|string
    {
        return 'ROLE_ADMIN';
    }

    public function canEdit(): bool|string
    {
        return 'ROLE_ADMIN';
    }

    public function canDelete(): bool|string
    {
        return 'ROLE_ADMIN';
    }
}
