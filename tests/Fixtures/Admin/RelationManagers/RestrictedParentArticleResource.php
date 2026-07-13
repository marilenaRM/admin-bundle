<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\RelationManagers;

use App\Entity\Article;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Restricted Parent Articles', slug: 'article-restricted-parent', order: 1012)]
final class RestrictedParentArticleResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Article::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('title'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            ShowAction::make(),
        ]);
    }

    public function configureRelationManagers(): array
    {
        return [RestrictedParentCommentsRelationManager::class];
    }

    public function canEditRecord(object $record): bool
    {
        return false;
    }
}
