<?= "<?php\n" ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
<?php if ($include_delete): ?>
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
<?php endif; ?>
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
<?php foreach ($field_imports as $import): ?>
use <?= $import ?>;
<?php endforeach; ?>
<?php foreach ($filter_imports as $import): ?>
use <?= $import ?>;
<?php endforeach; ?>
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use <?= $entity_class ?>;
<?php foreach ($extra_entity_imports as $import): ?>
use <?= $import ?>;
<?php endforeach; ?>

#[AsAdminResource(label: '<?= $resource_label ?>')]
final class <?= $class_name ?> extends AbstractResource
{
    public function getEntityClass(): string
    {
        return <?= $entity_short_name ?>::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            <?= $fields_code ?>

        ]);
    }
<?php if ($has_filters): ?>

    public function configureFilters(): FilterCollection
    {
        return FilterCollection::make([
            <?= $filters_code ?>

        ]);
    }
<?php endif; ?>

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make([
            CreateAction::make(),
            EditAction::make(),
<?php if ($include_delete): ?>
            DeleteAction::make(),
<?php endif; ?>
        ]);
    }
<?php if ($required_role): ?>

    public function canCreate(): bool|string
    {
        return '<?= $required_role ?>';
    }

    public function canEdit(): bool|string
    {
        return '<?= $required_role ?>';
    }
<?php if ($include_delete): ?>

    public function canDelete(): bool|string
    {
        return '<?= $required_role ?>';
    }
<?php endif; ?>
<?php endif; ?>
}
