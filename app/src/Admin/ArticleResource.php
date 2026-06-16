<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Article;
use App\Entity\ArticleStatus;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ExportAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\BooleanField;
use Sensiolabs\LumineAdminBundle\Field\ChoiceField;
use Sensiolabs\LumineAdminBundle\Field\CollectionField;
use Sensiolabs\LumineAdminBundle\Field\TagsField;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\ImageField;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\SlugField;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\RichTextField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Filter\BooleanFilter;
use Sensiolabs\LumineAdminBundle\Filter\DateRangeFilter;
use Sensiolabs\LumineAdminBundle\Filter\FilterCollection;
use Sensiolabs\LumineAdminBundle\Filter\SelectFilter;
use Sensiolabs\LumineAdminBundle\Filter\TextFilter;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\Form\Extension\Core\Type\TextType;

#[AsAdminResource(label: 'Articles', icon: 'document-text', order: 10)]
final class ArticleResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Article::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            Tabs::make()
                ->tab('Contenu', [
                    TextField::new('title')
                        ->setLabel('Titre')
                        ->setSortable()
                        ->setSearchable(),
                    RichTextField::new('content')
                        ->setLabel('Contenu')
                        ->withToolbar(['bold', 'italic', 'underline', 'insertOrderedList', 'insertUnorderedList'])
                        ->hideOnIndex(),
                    CollectionField::forType('takeaways', TextType::class)
                        ->setLabel('Points clés')
                        ->setEntryOptions(['label' => false])
                        ->hideOnIndex(),
                    ImageField::new('coverImage')
                        ->setLabel('Image de couverture')
                        ->setUploadDir('uploads/images')
                        ->setDeleteOrphans()
                        ->setThumbnailWidth(64)
                        ->setThumbnailHeight(64)
                        ->hideOnDetail(),
                ])
                ->tab('Publication', [
                    EnumField::forEnum('status', ArticleStatus::class)
                        ->setLabel('Statut')
                        ->setSortable()
                        ->colors([
                            'draft'     => 'gray',
                            'published' => 'green',
                            'archived'  => 'red',
                        ]),
                    DateTimeField::new('publishedAt')
                        ->setLabel('Publié le')
                        ->setFormat('d M Y H:i')
                        ->setSortable()
                        ->hideOnIndex(),
                    BooleanField::new('featured')
                        ->setLabel('À la une')
                        ->hideOnIndex(),
                    ChoiceField::new('priority')
                        ->setLabel('Priorité')
                        ->setChoices(['Basse' => 'low', 'Moyenne' => 'medium', 'Haute' => 'high'])
                        ->expanded()
                        ->badge()
                        ->hideOnIndex(),
                    ChoiceField::new('distributionChannels')
                        ->setLabel('Canaux')
                        ->setChoices(['Site web' => 'web', 'Newsletter' => 'newsletter', 'Réseaux sociaux' => 'social'])
                        ->expanded()
                        ->multiple()
                        ->hideOnIndex(),
                ])
                ->tab('Métadonnées', [
                    SlugField::make('slug')
                        ->setLabel('Slug')
                        ->generatedFrom('title')
                        ->hideOnIndex(),
                    NumberField::new('viewCount')
                        ->setLabel('Vues')
                        ->setSortable()
                        ->color(fn (mixed $value): string => (int) $value >= 1000 ? 'green' : 'gray')
                        ->onlyOnDetail()
                        ->hideWhen(fn ($security): bool => !$security->isGranted('ROLE_SUPER_ADMIN')),
                    TagsField::make('keywords')
                        ->setLabel('Mots-clés')
                        ->hideOnIndex(),
                ]),
        ]);
    }

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            TextFilter::new('title')->setLabel('Titre'),
            BooleanFilter::new('featured')->setLabel('À la une'),
            SelectFilter::new('status')
                ->setLabel('Statut')
                ->options(ArticleStatus::class)
                ->multiple(),
            DateRangeFilter::new('publishedAt')->setLabel('Publié entre'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            ShowAction::make(),
            EditAction::make(),
            DeleteAction::make(),
            ExportAction::make(),
        ]);
    }

    public function isGloballySearchable(): bool
    {
        return true;
    }

    public function configureGlobalSearchFields(): array
    {
        return ['title', 'content'];
    }

    public function getEntityIdentifier(object $entity): string|int
    {
        return $entity->getSlug() ?? $entity->getId();
    }

    public function findDataItem(EntityManagerInterface $em, int|string $id): ?object
    {
        return $em->getRepository($this->getEntityClass())->findOneBy(['slug' => $id])
            ?? $em->getRepository($this->getEntityClass())->find($id);
    }

    public function configureRelationManagers(): array
    {
        return [ArticleCommentsRelationManager::class];
    }

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make([
            BulkDeleteAction::make(),
            BulkAction::make(
                'publish',
                function (array $ids, EntityManagerInterface $em): void {
                    $now = new \DateTimeImmutable();
                    foreach ($em->getRepository(Article::class)->findBy(['id' => $ids]) as $article) {
                        $article->setStatus(ArticleStatus::Published);
                        if ($article->getPublishedAt() === null) {
                            $article->setPublishedAt($now);
                        }
                    }
                    $em->flush();
                }
            )
                ->setLabel('Publier')
                ->setIcon('check')
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
