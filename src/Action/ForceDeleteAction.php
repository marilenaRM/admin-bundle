<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ForceDeleteAction extends AbstractAction
{
    public function getName(): string { return 'force_delete'; }
    public function getLabel(): string { return 'action.force_delete'; }
    public function getIcon(): string { return 'trash'; }
}
