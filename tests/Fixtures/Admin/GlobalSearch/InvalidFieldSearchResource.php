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

#[AsAdminResource(label: 'CanShowFalseGSResource', slug: 'product-canshow-false-gs', order: 9991)]
final class InvalidFieldSearchResource extends AbstractResource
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
        return false;
    }

    public function configureGlobalSearchFields(): array
    {
        return ['name'];
    }
}
