<?php

declare(strict_types=1);

namespace App\Admin;

use App\Admin\Showcase\ShowcaseFeature;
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

#[AsAdminResource(label: 'resource.settings.label', icon: 'cog', order: 100)]
final class SettingsResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Setting::class;
    }

    public function getShowcasedFeatures(): array
    {
        return ShowcaseFeature::descriptors(
            ShowcaseFeature::ColorField,
            ShowcaseFeature::RangeField,
            ShowcaseFeature::KeyValueField,
        );
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::new('id')
                ->setLabel('settings.field.id')
                ->hideOnForm(),
            ColorField::new('brandColor')
                ->setLabel('settings.field.brand_color'),
            RangeField::new('itemsPerPage')
                ->setLabel('settings.field.items_per_page')
                ->withMin(5)
                ->withMax(100)
                ->withStep(5),
            KeyValueField::new('metadata')
                ->setLabel('settings.field.metadata')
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
