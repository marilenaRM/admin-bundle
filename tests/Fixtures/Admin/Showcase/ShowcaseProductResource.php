<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\Showcase;

use App\Entity\Product;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Showcase products', slug: 'showcase-product')]
final class ShowcaseProductResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return Product::class;
    }

    public function configureFields(): FieldCollection
    {
        return FieldCollection::make([
            TextField::make('name')->setSearchable(),
        ]);
    }

    public function configureActions(): ActionCollection
    {
        return ActionCollection::make();
    }

    public function getShowcasedFeatures(): array
    {
        return [
            ['key' => 'text_field', 'label' => 'Text field', 'doc' => 'https://example.test/docs/fields/text'],
            ['key' => 'searchable', 'label' => 'Searchable column'],
        ];
    }
}
