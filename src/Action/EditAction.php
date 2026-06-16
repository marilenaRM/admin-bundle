<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class EditAction extends AbstractAction
{
    public function getName(): string { return 'edit'; }
    public function getLabel(): string { return 'action.edit'; }
    public function getIcon(): string { return 'pencil'; }
}
