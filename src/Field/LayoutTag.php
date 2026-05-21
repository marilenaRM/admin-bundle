<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Field;

enum LayoutTag
{
    case HIDE_ON_INDEX;
    case HIDE_ON_FORM;
    case ONLY_ON_DETAIL;
}
