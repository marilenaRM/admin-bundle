<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\FieldPermission;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\Product;

#[AsAdminResource(label: 'Secured Field Products', icon: 'shopping-bag', slug: 'secured-field-product')]
final class SecuredFieldProductResource extends AbstractResource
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
                ->setPermission('ROLE_SUPERADMIN'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
        ]);
    }
}
