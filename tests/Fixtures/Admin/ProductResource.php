<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Dashboard\Widget\StatsCard;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\QueryBuilderFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Sensiolabs\LumineAdminBundle\Resource\ResourceListState;
use Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity\Product;

#[AsAdminResource(label: 'Produits', icon: 'shopping-bag', order: 2)]
final class ProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name')
                ->setLabel('Nom du produit')
                ->setSortable()
                ->setSearchable(),
            NumberField::make('price')
                ->setLabel('Prix (€)')
                ->setSortable(),
            TextField::make('description')
                ->setLabel('Description')
                ->hideOnIndex(),
            BooleanField::make('inStock')
                ->setLabel('En stock'),
            DateTimeField::make('createdAt')
                ->setLabel('Créé le')
                ->setSortable()
                ->hideOnForm(),
        ]);
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            TextFilter::make('name')->setLabel('Name'),
            BooleanFilter::make('inStock')->setLabel('In Stock'),
            QueryBuilderFilter::make('advanced')
                ->setLabel('Advanced filters')
                ->addTextField('name', 'Name')
                ->addBooleanField('inStock', 'In stock')
                ->addNumberField('price', 'Price')
                ->addDateField('createdAt', 'Created at'),
        ]);
    }

    public function configureListWidgets(): array
    {
        return [
            StatsCard::make('Matching products')
                ->withValue(function (EntityManagerInterface $em, ResourceListState $state): int {
                    $qb = $this->buildFilteredQueryBuilder($em, $this->configureFields(), $state->toCriteria());
                    $alias = $qb->getRootAliases()[0];

                    return (int) $qb->select(sprintf('COUNT(%s)', $alias))
                        ->resetDQLPart('orderBy')
                        ->getQuery()
                        ->getSingleScalarResult();
                }),
        ];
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
