<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Action;

final class CreateAction extends AbstractAction
{
    public function getName(): string { return 'create'; }
    public function getLabel(): string { return 'Nouveau'; }
    public function getIcon(): string { return 'plus'; }
}
