<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\CodeNamedRecord;

#[AsAdminResource(label: 'Code records', slug: 'code-record')]
final class CodeNamedRecordResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return CodeNamedRecord::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('code')->setLabel('Code'),
            TextField::make('name')->setLabel('Name'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public function getEntityIdentifier(object $entity): string|int
    {
        return $entity->getCode();
    }
}
