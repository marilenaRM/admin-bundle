<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ModalActions;

use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionInterruptedException;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\BulkActionCollection;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ModalSecondaryAction;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\RowActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\NumberField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\Translation\TranslatableMessage;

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
            TextField::make('name'),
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
                    TextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {})
                ->requireRole('ROLE_SUPER_ADMIN'),
            ModalAction::make('permissionBlocked')
                ->setLabel('Permission blocked')
                ->form([
                    TextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {}),
            ModalAction::make('validateRequired')
                ->setLabel('Validate required')
                ->form([
                    RequiredTextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->setName($data['name']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('failDomain')
                ->setLabel('Fail domain')
                ->form([
                    NumberField::make('percent'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->applyDiscount((int) $data['percent']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('rename')
                ->setLabel('Rename')
                ->form([
                    TextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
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
                    TextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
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
                    TextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
                    if (!$record instanceof Product) {
                        return;
                    }

                    $record->setName($data['name']);
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('failSecondary')
                ->setLabel('Fail secondary')
                ->form([
                    TextField::make('name'),
                ])
                ->action(static function (object $record, array $data, DataProviderInterface $dataProvider): void {})
                ->addSecondaryAction(
                    ModalSecondaryAction::make('throwLogic')
                        ->setLabel('Throw')
                        ->action(static function (): void {
                            throw new \LogicException('Secondary domain error');
                        }),
                )
                ->skipRecordPermissionCheck(),
            ModalAction::make('lifecycleSuccess')
                ->setLabel('Lifecycle success')
                ->handle(static function (object $record): void {
                    if ($record instanceof Product) {
                        $record->setName($record->getName() . ':handle');
                    }
                })
                ->validateUsing(static fn (): null => null)
                ->before(static function (object $record): void {
                    if ($record instanceof Product) {
                        $record->setName($record->getName() . ':before');
                    }
                })
                ->after(static function (object $record): void {
                    if ($record instanceof Product) {
                        $record->setName($record->getName() . ':after');
                    }
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('lifecycleInterrupted')
                ->setLabel('Lifecycle interrupted')
                ->validateUsing(static fn (): string => 'The total must be positive.')
                ->handle(static function (object $record): void {
                    if ($record instanceof Product) {
                        $record->setName('This must not be persisted');
                    }
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('lifecycleTranslatedInterruption')
                ->setLabel('Lifecycle translated interruption')
                ->validateUsing(static fn (): TranslatableMessage => new TranslatableMessage('product.action.discount_requires_positive_price'))
                ->skipRecordPermissionCheck(),
            ModalAction::make('lifecycleBeforeInterrupted')
                ->setLabel('Lifecycle before interrupted')
                ->before(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
                    if ($record instanceof Product) {
                        $record->setName('This before flush must be rolled back');
                        $dataProvider->flush();
                    }

                    throw new ActionInterruptedException('Approval is closed.');
                })
                ->handle(static function (object $record): void {
                    if ($record instanceof Product) {
                        $record->setName('This handler must not run');
                    }
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('lifecycleException')
                ->setLabel('Lifecycle exception')
                ->handle(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
                    if ($record instanceof Product) {
                        $record->setName('This must be rolled back');
                        $dataProvider->flush();
                    }

                    throw new \RuntimeException('Unsafe internal detail');
                })
                ->skipRecordPermissionCheck(),
            ModalAction::make('lifecycleAfterException')
                ->setLabel('Lifecycle after exception')
                ->handle(static function (object $record, array $data, DataProviderInterface $dataProvider): void {
                    if ($record instanceof Product) {
                        $record->setName('This flush must be rolled back');
                        $dataProvider->flush();
                    }
                })
                ->after(static fn () => throw new \RuntimeException('After failed'))
                ->skipRecordPermissionCheck(),
        ]);
    }

    public function configureBulkActions(): BulkActionCollection
    {
        return BulkActionCollection::make([
            BulkAction::make('lifecycleSuccess')
                ->handle(static function (array $ids, DataProviderInterface $dataProvider): void {
                    foreach ($ids as $id) {
                        $product = $dataProvider->findOne(Product::class, $id);
                        if ($product instanceof Product) {
                            $product->setName($product->getName() . ':handle');
                        }
                    }
                })
                ->after(static function (array $ids, DataProviderInterface $dataProvider): void {
                    foreach ($ids as $id) {
                        $product = $dataProvider->findOne(Product::class, $id);
                        if ($product instanceof Product) {
                            $product->setName($product->getName() . ':after');
                        }
                    }
                }),
            BulkAction::make('lifecycleInterrupted')
                ->validateUsing(static fn (): string => 'Bulk processing is closed.')
                ->handle(static function (array $ids, DataProviderInterface $dataProvider): void {
                    foreach ($ids as $id) {
                        $product = $dataProvider->findOne(Product::class, $id);
                        if ($product instanceof Product) {
                            $product->setName('This must not be persisted');
                        }
                    }
                }),
            BulkAction::make('lifecycleException')
                ->handle(static function (array $ids, DataProviderInterface $dataProvider): void {
                    foreach ($ids as $id) {
                        $product = $dataProvider->findOne(Product::class, $id);
                        if ($product instanceof Product) {
                            $product->setName('This flush must be rolled back');
                        }
                    }
                    $dataProvider->flush();

                    throw new \RuntimeException('Unsafe internal detail');
                }),
        ]);
    }

    public function configureRowActions(): RowActionCollection
    {
        return RowActionCollection::make([
            RowAction::make('restrictedLink')
                ->setLabel('Restricted row link')
                ->setRoute('admin_resource_show', fn (object $record): array => [
                    'resourceSlug' => $this->getSlug(),
                    'id' => $this->getEntityIdentifier($record),
                ])
                ->requireRole('ROLE_SUPER_ADMIN'),
        ]);
    }

    public function canEditRecord(object $record): bool
    {
        return false;
    }
}
