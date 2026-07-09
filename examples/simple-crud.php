<?php

/**
 * Simple CRUD — basic resource with all four actions.
 *
 * This is the most common setup: sortable list, searchable fields,
 * create/edit/delete/show actions, all protected by ROLE_ADMIN.
 */

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Article;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Articles', icon: 'file-text', order: 1)]
final class ArticleResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Article::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('title')
                ->setSortable()
                ->setSearchable(),
            TextField::make('slug')
                ->hideOnIndex(),       // shown on form and detail only
            BooleanField::make('published')
                ->setLabel('Published'),
            DateTimeField::make('publishedAt')
                ->setLabel('Published at')
                ->setSortable()
                ->hideOnForm(),        // audit field — no form input
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }
}
