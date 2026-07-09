---
title: Simple CRUD
description: Basic resource with all four actions — the most common setup.
---

```php
// src/Admin/ArticleResource.php
use Sensiolabs\LumineAdminBundle\Action\{ActionCollection, CreateAction, DeleteAction, EditAction, ShowAction};
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\{BooleanField, DateTimeField, FieldCollection, TextField};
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
                ->hideOnIndex(),       // visible on form and detail only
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
```

## What this gives you

- **List** at `/admin/article` — sortable by title and publishedAt, full-text search on title and slug.
- **Create** form at `/admin/article/new`.
- **Detail** view at `/admin/article/{id}` — shows all fields including the slug.
- **Edit** form at `/admin/article/{id}/edit`.
- **Delete** POST at `/admin/article/{id}/delete` — with confirmation modal.

All protected by `ROLE_ADMIN` (the global guard role).
