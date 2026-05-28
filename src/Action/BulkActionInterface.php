<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

interface BulkActionInterface
{
    public function getName(): string;
    public function getLabel(): string;
    public function getIcon(): string;
    public function getRequiredRole(): ?string;

    /** @param list<string> $ids */
    public function execute(array $ids, EntityManagerInterface $em, AbstractResource $resource): void;
}
