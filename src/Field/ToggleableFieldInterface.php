<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

interface ToggleableFieldInterface
{
    public function isToggleable(): bool;
}
