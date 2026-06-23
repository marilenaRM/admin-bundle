<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Entity;

enum ProductStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
