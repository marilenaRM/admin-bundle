<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Action;

final class ShowAction extends AbstractAction
{
    public function getName(): string { return 'show'; }
    public function getLabel(): string { return 'Voir'; }
    public function getIcon(): string { return 'eye'; }
}
