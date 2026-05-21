<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Action;

final class DeleteAction extends AbstractAction
{
    public function getName(): string { return 'delete'; }
    public function getLabel(): string { return 'Delete'; }
    public function getIcon(): string { return 'trash'; }
}
