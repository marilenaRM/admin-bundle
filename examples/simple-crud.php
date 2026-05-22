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
use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\CreateAction;
use Maruf\AdminBundle\Action\DeleteAction;
use Maruf\AdminBundle\Action\EditAction;
use Maruf\AdminBundle\Action\ShowAction;
use Maruf\AdminBundle\Attribute\AsAdminResource;
use Maruf\AdminBundle\Field\BooleanField;
use Maruf\AdminBundle\Field\DateTimeField;
use Maruf\AdminBundle\Field\FieldCollection;
use Maruf\AdminBundle\Field\TextField;
use Maruf\AdminBundle\Resource\AbstractResource;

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
            TextField::new('title')
                ->setSortable()
                ->setSearchable(),
            TextField::new('slug')
                ->hideOnIndex(),       // shown on form and detail only
            BooleanField::new('published')
                ->setLabel('Published'),
            DateTimeField::new('publishedAt')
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
