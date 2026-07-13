<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ImportExport;

use App\Entity\User;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Column Mapping User Import', slug: 'user-import-column-mapping', order: 1008)]
final class ColumnMappingUserImportResource extends AbstractResource
{
    public function getEntityClass(): string
    {
        return User::class;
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
            ImportAction::make()
                ->withColumnMapping(['Nom' => 'name', 'Courriel' => 'email'])
                ->withHandler($this->createUser(...)),
        ]);
    }

    private function createUser(array $row, DataProviderInterface $provider): ?string
    {
        $provider->persist((new User())
            ->setName($row['name'])
            ->setEmail($row['email'])
            ->setPassword('')
            ->setRoles([])
        );

        return null;
    }
}
