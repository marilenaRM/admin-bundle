<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\BulkDelete;

use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Restricted Bulk Delete Products', slug: 'product-bulk-restricted', order: 1010)]
final class CanDeleteRestrictedProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([]);
    }

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make([
            BulkDeleteAction::make(),
        ]);
    }

    public function canDeleteRecord(object $record): bool
    {
        if (!$record instanceof Product) {
            return false;
        }

        return !str_starts_with($record->getName(), 'Protected');
    }
}
