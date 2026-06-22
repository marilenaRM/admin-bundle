<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

interface CopyableFieldInterface
{
    public function isCopyable(): bool;

    public function getCopyValue(mixed $rawValue): string;
}
