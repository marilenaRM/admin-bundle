<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Comment;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource]
final class CommentResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Comment::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('author')
                ->setLabel('Auteur')
                ->setSortable()
                ->setSearchable(),
            TextareaField::new('content')
                ->setLabel('Contenu')
                ->setSearchable()
                ->hideOnIndex(),
            DateTimeField::new('createdAt')
                ->setLabel('Créé le')
                ->setFormat('d M Y H:i')
                ->setSortable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            ShowAction::make(),
        ]);
    }
}
