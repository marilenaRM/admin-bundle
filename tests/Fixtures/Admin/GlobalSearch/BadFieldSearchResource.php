<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\GlobalSearch;

use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'BadFieldGSResource', slug: 'product-bad-field-gs', order: 9992)]
final class BadFieldSearchResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([TextField::make('name')]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([ShowAction::make()]);
    }

    public function isGloballySearchable(): bool
    {
        return true;
    }

    public function canShow(): bool|string
    {
        return true;
    }

    public function configureGlobalSearchFields(): array
    {
        return ['this_field_does_not_exist'];
    }
}
