<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ModalActions;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ModalSecondaryAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Modal Action Products', slug: 'product-modal', order: 1006)]
final class ModalActionProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('name'),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            EditAction::make(),
        ]);
    }

    public function configureModalActions(): ModalActionCollection
    {
        return ModalActionCollection::make([
            ModalAction::make('restricted')
                ->setLabel('Restricted modal')
                ->form([
                    TextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {})
                ->requireRole('ROLE_SUPER_ADMIN'),
            ModalAction::make('permissionBlocked')
                ->setLabel('Permission blocked')
                ->form([
                    TextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {}),
            ModalAction::make('validateRequired')
                ->setLabel('Validate required')
                ->form([
                    RequiredTextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->setName($data['name']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('failDomain')
                ->setLabel('Fail domain')
                ->form([
                    NumberField::new('percent'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->applyDiscount((int) $data['percent']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('rename')
                ->setLabel('Rename')
                ->form([
                    TextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->setName($data['name']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('shipAndNotify')
                ->setLabel('Ship and notify')
                ->setModalHeading('Ship order')
                ->setModalDescription('Mark as shipped and notify customer')
                ->setModalIcon('truck')
                ->setModalColor('green')
                ->form([
                    TextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->setName('shipped:' . $data['name']);
                })
                ->addSecondaryAction(
                    ModalSecondaryAction::make('notifyOnly')
                        ->setLabel('Notify only')
                        ->action(static function (object $record, array $data): void {
                            if (!$record instanceof Product) {
                                return;
                            }

                            $record->setName('notified:' . $data['name']);
                        }),
                )
                ->skipRecordPermissionCheck(),
            ModalAction::make('slideOverRename')
                ->setLabel('Slide-over rename')
                ->slideOver()
                ->form([
                    TextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->setName($data['name']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('failSecondary')
                ->setLabel('Fail secondary')
                ->form([
                    TextField::new('name'),
                ])
                ->action(static function (object $record, array $data, EntityManagerInterface $em): void {})
                ->addSecondaryAction(
                    ModalSecondaryAction::make('throwLogic')
                        ->setLabel('Throw')
                        ->action(static function (): void {
                            throw new \LogicException('Secondary domain error');
                        }),
                )
                ->skipRecordPermissionCheck(),
        ]);
    }

    public function canEditRecord(object $record): bool
    {
        return false;
    }
}
