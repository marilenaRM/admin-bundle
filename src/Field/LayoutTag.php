<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

enum LayoutTag
{
    case HIDE_ON_INDEX;
    case HIDE_ON_FORM;
    case ONLY_ON_DETAIL;
    case HIDE_ON_DETAIL;
}
