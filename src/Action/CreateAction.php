<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class CreateAction extends AbstractAction
{
    public function getName(): string { return 'create'; }
    public function getLabel(): string { return 'New'; }
    public function getIcon(): string { return 'plus'; }
}
