<?= "<?php\n" ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

use Maruf\AdminBundle\Action\ActionCollection;
use Maruf\AdminBundle\Action\CreateAction;
use Maruf\AdminBundle\Action\DeleteAction;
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
            DeleteAction::make(),
        ]);
    }
}
