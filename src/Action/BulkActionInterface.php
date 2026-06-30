<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

interface BulkActionInterface
{
    public function getName(): string;
    public function getLabel(): string;
    public function getIcon(): string;
    public function getRequiredRole(): string|object|null;

    /** @param list<string> $ids */
    public function execute(array $ids, DataProviderInterface $dataProvider, AbstractResource $resource): void;
}
