<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ReplicateAction extends AbstractAction
{
    public function getName(): string { return 'replicate'; }
    public function getLabel(): string { return 'action.replicate'; }
    public function getIcon(): string { return 'document-duplicate'; }
}
