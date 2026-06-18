<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Security;

use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final readonly class AdminAuthorizationSubject
{
    public function __construct(
        public AbstractResource $resource,
        public ?object $record = null,
    ) {}
}
