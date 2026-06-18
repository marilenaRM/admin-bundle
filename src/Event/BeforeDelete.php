<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Event;

use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Contracts\EventDispatcher\Event;

final class BeforeDelete extends Event
{
    public function __construct(
        public readonly object $entity,
        public readonly AbstractResource $resource,
    ) {}
}
