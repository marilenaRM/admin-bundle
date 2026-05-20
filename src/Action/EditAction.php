<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Action;

final class EditAction extends AbstractAction
{
    public function getName(): string { return 'edit'; }
    public function getLabel(): string { return 'Modifier'; }
    public function getIcon(): string { return 'pencil'; }
}
