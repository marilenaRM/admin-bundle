<?php

declare(strict_types=1);

namespace App\Admin;

use App\Admin\Field\ProductPriceField;
use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Tag;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\ImageField;
use Sensiolabs\LumineAdminBundle\Field\MoneyField;
use Sensiolabs\LumineAdminBundle\Field\RelationField;
use Sensiolabs\LumineAdminBundle\Field\Section;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\EntityFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\NumberRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Produits', icon: 'shopping-bag', order: 2)]
final class ProductResource extends AbstractResource
{
    public function __construct()
    {
        parent::__construct();
        $this->setBadge(fn (EntityManagerInterface $em) => $em->getRepository(Product::class)->count(['inStock' => false]));
        $this->setBadgeColor('red');
    }

    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')
                ->setLabel('Nom')
                ->setSortable()
                ->setSearchable(),
            ImageField::new('coverImage')
                ->setLabel('Image')
                ->setUploadDir('uploads/images/products')
                ->setDeleteOrphans()
                ->setThumbnailWidth(56)
                ->setThumbnailHeight(56),
            TextareaField::new('description')
                ->setLabel('Description')
                ->setRows(5)
                ->hideOnIndex(),
            Section::make('Tarification')
                ->description('Prix catalogue et disponibilité utilisés par les équipes commerciales.')
                ->columns(2)
                ->fields([
                    ProductPriceField::new('priceListing')
                        ->setLabel('Prix')
                        ->hideOnForm()
                        ->hideOnDetail(),
                    MoneyField::new('price')
                        ->setLabel('Prix')
                        ->setCurrency('EUR')
                        ->setSortable()
                        ->hideOnIndex(),
                    BooleanField::new('inStock')
                        ->setLabel('En stock'),
                ]),
            Section::make('Classification')
                ->description('Organisation du catalogue et tags visibles dans les filtres.')
                ->collapsible()
                ->fields([
                    RelationField::forEntity('category', Category::class, 'name')
                        ->setLabel('Catégorie')
                        ->setQueryBuilder(fn ($repo) => $repo->createQueryBuilder('c')->orderBy('c.name', 'ASC')),
                    RelationField::forEntity('tags', Tag::class, 'name')
                        ->setLabel('Tags')
                        ->setChoiceLabel(fn (Tag $tag): string => sprintf('%s #%d', $tag->getName(), $tag->getId()))
                        ->multiple()
                        ->expanded()
                        ->setQueryBuilder(fn ($repo) => $repo->createQueryBuilder('t')->orderBy('t.name', 'ASC')),
                ]),
            DateTimeField::new('createdAt')
                ->setLabel('Créé le')
                ->setFormat('Y-m-d H:i')
                ->setSortable()
                ->hideOnForm(),
        ]);
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            TextFilter::new('name')->setLabel('Nom'),
            BooleanFilter::new('inStock')->setLabel('En stock'),
            NumberRangeFilter::new('price')->setLabel('Prix (€)')->setMin(0),
            DateRangeFilter::new('createdAt')->setLabel('Créé entre'),
            EntityFilter::new('category')->setLabel('Catégorie (entity)'),
            SelectFilter::new('tags_filter')
                ->withField('tags')
                ->setLabel('Tags')
                ->options(fn (\Doctrine\ORM\EntityManagerInterface $em) => $em->getRepository(Tag::class)->findAll())
                ->multiple()
                ->asCollectionRelation(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
            ExportAction::make()->withFormats(['csv', 'xlsx'])->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make([
            BulkDeleteAction::make()->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }

    public function configureRowActions(): RowActionCollection
    {
        return RowActionCollection::make([
            RowAction::make('show_product')
                ->setLabel('Fiche')
                ->setRoute('admin_resource_show', fn(object $entity) => [
                    'resourceSlug' => 'product',
                    'id' => $entity->getId(),
                ]),
        ]);
    }

    public function isGloballySearchable(): bool
    {
        return true;
    }

    /** @return list<string> */
    public function configureGlobalSearchFields(): array
    {
        return ['name', 'description'];
    }

    public function configureModalActions(): ModalActionCollection
    {
        return ModalActionCollection::make([
            ModalAction::make('applyDiscount')
                ->setLabel('Appliquer remise')
                ->setIcon('percent')
                ->form([
                    NumberField::new('percent')
                        ->setLabel('% de remise')
                        ->setMin(1)
                        ->setMax(100),
                ])
                ->action(fn (object $record, array $data, EntityManagerInterface $em) => $record->applyDiscount((int) $data['percent']))
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
