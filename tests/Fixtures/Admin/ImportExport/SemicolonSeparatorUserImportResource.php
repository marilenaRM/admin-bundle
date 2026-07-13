<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\ImportExport;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionCollection;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminResource;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

#[AsAdminResource(label: 'Semicolon Separator User Import', slug: 'user-import-semicolon', order: 1007)]
final class SemicolonSeparatorUserImportResource extends AbstractResource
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
                ->withSeparator(';')
                ->withHandler($this->createUser(...)),
        ]);
    }

    private function createUser(array $row, EntityManagerInterface $em): ?string
    {
        $em->persist((new User())
            ->setName($row['name'])
            ->setEmail($row['email'])
            ->setPassword('')
            ->setRoles([])
        );

        return null;
    }
}
