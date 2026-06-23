<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

interface GroupableFieldInterface
{
    public function isGroupable(): bool;

    /** Returns a human-readable label for the group identified by the given raw field value. */
    public function getGroupLabelFor(mixed $value): string;

    /** Returns a stable scalar key used for group boundary detection and ordering. */
    public function getGroupSortValue(mixed $value): string;
}
