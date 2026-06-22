<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Filter;

enum FilterLayout: string
{
    case Inline = 'inline';
    case CollapsiblePanel = 'collapsible_panel';
    case AboveContent = 'above_content';
}
