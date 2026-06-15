<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Media;
use App\Entity\MediaType;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\BulkDeleteAction;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\DateTimeField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FileField;
use Sensiolabs\LumineAdminBundle\Field\ImageField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsAdminResource(label: 'Médias', icon: 'photo', order: 25)]
final class MediaResource extends AbstractResource
{
    private const string UPLOAD_DIR_IMAGES    = 'uploads/media';
    private const string UPLOAD_DIR_DOCUMENTS = 'uploads/documents';

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    public function getEntityClass(): string
    {
        return Media::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name')
                ->setLabel('Nom')
                ->setSortable()
                ->setSearchable(),
            EnumField::forEnum('type', MediaType::class)
                ->setLabel('Type')
                ->setSortable()
                ->colors([
                    'image'    => 'blue',
                    'document' => 'yellow',
                    'video'    => 'purple',
                ]),
            ImageField::new('filePath')
                ->setLabel('Image')
                ->setUploadDir(self::UPLOAD_DIR_IMAGES)
                ->setDeleteOrphans()
                ->setThumbnailWidth(40)
                ->setThumbnailHeight(40)
                ->setAllowedMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->setMaxSize('5M'),
            FileField::new('document')
                ->setLabel('Document')
                ->setUploadDir(self::UPLOAD_DIR_DOCUMENTS)
                ->setDeleteOrphans()
                ->setAllowedMimeTypes(['application/pdf', 'application/zip'])
                ->hideOnIndex(),
            DateTimeField::new('createdAt')
                ->setLabel('Créé le')
                ->setSortable()
                ->hideOnForm(),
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

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make([
            BulkDeleteAction::make(),
            BulkAction::make(
                'delete_files',
                function (array $ids, EntityManagerInterface $em): void {
                    foreach ($em->getRepository(Media::class)->findBy(['id' => $ids]) as $media) {
                        $pairs = [
                            [$media->getFilePath(), $this->projectDir . '/public/' . self::UPLOAD_DIR_IMAGES . '/'],
                            [$media->getDocument(), $this->projectDir . '/public/' . self::UPLOAD_DIR_DOCUMENTS . '/'],
                        ];
                        foreach ($pairs as [$filename, $dir]) {
                            if ($filename !== null && is_file($dir . $filename)) {
                                unlink($dir . $filename);
                            }
                        }
                        $media->setFilePath(null);
                        $media->setDocument(null);
                        $media->setMimeType(null);
                        $media->setFileSize(null);
                    }
                    $em->flush();
                }
            )
                ->setLabel('Supprimer les fichiers')
                ->setIcon('trash')
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }
}
