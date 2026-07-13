<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ToggleableColumns;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\Section;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\Product;

/**
 * Resource with toggleable fields — including one nested inside a Section.
 * Used to test the lumine-table-columns Stimulus controller wiring.
 */
#[AsAdminResource(label: 'Toggleable products', slug: 'toggleable-product')]
final class ToggleableProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name')
                ->setLabel('Name')
                ->setSortable(),
            NumberField::make('price')
                ->setLabel('Price')
                ->toggleable(),
            Section::make('Details')
                ->withCollapsible()
                ->withFields([
                    BooleanField::make('inStock')
                        ->setLabel('In stock')
                        ->toggleable(),
                ]),
            DateTimeField::make('createdAt')
                ->setLabel('Created at')
                ->toggleable()
                ->hideOnForm(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make();
    }
}
