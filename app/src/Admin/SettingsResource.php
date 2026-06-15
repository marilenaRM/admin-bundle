<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Setting;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\ColorField;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\KeyValueField;
use Sensiolabs\LumineAdminBundle\Field\RangeField;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Paramètres', icon: 'cog', order: 100)]
final class SettingsResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Setting::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('id')
                ->setLabel('ID')
                ->hideOnForm(),
            ColorField::new('brandColor')
                ->setLabel('Couleur principale'),
            RangeField::new('itemsPerPage')
                ->setLabel('Éléments par page')
                ->min(5)
                ->max(100)
                ->step(5),
            KeyValueField::new('metadata')
                ->setLabel('Métadonnées')
                ->setRows(10)
                ->hideOnIndex(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            ShowAction::make(),
            EditAction::make(),
        ]);
    }
}
