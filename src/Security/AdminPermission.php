<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Security;

enum AdminPermission: string
{
    case List = 'LUMINE_ADMIN_LIST';
    case View = 'LUMINE_ADMIN_VIEW';
    case Create = 'LUMINE_ADMIN_CREATE';
    case Edit = 'LUMINE_ADMIN_EDIT';
    case Delete = 'LUMINE_ADMIN_DELETE';
    case Restore = 'LUMINE_ADMIN_RESTORE';
    case ForceDelete = 'LUMINE_ADMIN_FORCE_DELETE';
    case Export = 'LUMINE_ADMIN_EXPORT';
    case Import = 'LUMINE_ADMIN_IMPORT';
    case Replicate = 'LUMINE_ADMIN_REPLICATE';
}
