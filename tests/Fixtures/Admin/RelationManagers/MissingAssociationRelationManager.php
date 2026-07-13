<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\RelationManagers;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager;

final class MissingAssociationRelationManager extends AbstractRelationManager
{
    protected string $relationship = 'missingComments';

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('author'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
        ]);
    }
}
