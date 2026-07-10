<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\TabScope;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use Doctrine\ORM\QueryBuilder;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\TableTab\TableTab;
use Sensiolabs\LumineAdminBundle\TableTab\TableTabCollection;

#[AsAdminResource(label: 'Tabbed Articles', slug: 'article-tabbed')]
final class TabbedArticleResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Article::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('title')
                ->setLabel('Title')
                ->setSearchable()
                ->setSortable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            ShowAction::make(),
        ]);
    }

    public function configureTableTabs(): TableTabCollection
    {
        return TableTabCollection::make([
            TableTab::make('all', 'table_tab.all')
                ->withOrder(0),
            TableTab::make('draft', 'article.tab_scope.draft')
                ->withQuery(static function (QueryBuilder $qb): void {
                    $qb->andWhere($qb->getRootAliases()[0].'.status = :tab_status')
                       ->setParameter('tab_status', ArticleStatus::Draft);
                })
                ->withOrder(1)
                ->withBadge(),
            TableTab::make('published', 'article.tab_scope.published')
                ->withQuery(static function (QueryBuilder $qb): void {
                    $qb->andWhere($qb->getRootAliases()[0].'.status = :tab_status')
                       ->setParameter('tab_status', ArticleStatus::Published);
                })
                ->withOrder(2)
                ->withBadge(),
            TableTab::make('archived', 'article.tab_scope.archived')
                ->withQuery(static function (QueryBuilder $qb): void {
                    $qb->andWhere($qb->getRootAliases()[0].'.status = :tab_status')
                       ->setParameter('tab_status', ArticleStatus::Archived);
                })
                ->withOrder(3),
        ]);
    }
}
