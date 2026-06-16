<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class DeleteAction extends AbstractAction
{
    public function getName(): string { return 'delete'; }
    public function getLabel(): string { return 'action.delete'; }
    public function getIcon(): string { return 'trash'; }
}
