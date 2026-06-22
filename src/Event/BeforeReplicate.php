<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Event;

use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Contracts\EventDispatcher\Event;

final class BeforeReplicate extends Event
{
    public function __construct(
        public readonly object $original,
        public readonly object $clone,
        public readonly AbstractResource $resource,
    ) {}
}
