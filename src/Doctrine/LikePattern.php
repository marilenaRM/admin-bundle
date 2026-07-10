<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Doctrine;

final class LikePattern
{
    public static function contains(string $value): string
    {
        return '%' . self::escape($value) . '%';
    }

    public static function startsWith(string $value): string
    {
        return self::escape($value) . '%';
    }

    public static function endsWith(string $value): string
    {
        return '%' . self::escape($value);
    }

    private static function escape(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
