<?= "<?php\n" ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\CreateAction;
<?php if ($include_delete): ?>
use Maruf\AdminBundle\Action\DeleteAction;
<?php endif; ?>
use Maruf\AdminBundle\Action\EditAction;
use Maruf\AdminBundle\Attribute\AsAdminResource;
use Maruf\AdminBundle\Field\FieldCollection;
use Maruf\AdminBundle\Field\BooleanField;
use Maruf\AdminBundle\Field\DateTimeField;
use Maruf\AdminBundle\Field\EmailField;
use Maruf\AdminBundle\Field\NumberField;
use Maruf\AdminBundle\Field\TextField;
use Maruf\AdminBundle\Resource\AbstractResource;
use <?= $entity_class ?>;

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
