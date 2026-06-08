<?php

declare(strict_types=1);

namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Relation\AbstractRelationManager;

final class ArticleCommentsRelationManager extends AbstractRelationManager
{
    protected string $relationship = 'comments';

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('author')->setLabel('Auteur'),
            TextareaField::new('content')->setLabel('Contenu')->setRows(4),
            DateTimeField::new('createdAt')->setLabel('Créé le')->hideOnForm(),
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
