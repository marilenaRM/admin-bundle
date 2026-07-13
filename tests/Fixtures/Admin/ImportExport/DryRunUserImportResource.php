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

#[AsAdminResource(label: 'Dry Run User Import', slug: 'user-import-dry-run', order: 1009)]
final class DryRunUserImportResource extends AbstractResource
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
                ->withColumns(['name', 'email'])
                ->withDryRun()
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
