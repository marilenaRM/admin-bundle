<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ShowAction extends AbstractAction
{
    public function getName(): string { return 'show'; }
    public function getLabel(): string { return 'action.show'; }
    public function getIcon(): string { return 'eye'; }
}
