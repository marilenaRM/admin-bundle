<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

enum ActionPlacement: string
{
    case List = 'list';
    case Header = 'header';
}
