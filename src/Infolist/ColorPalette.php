<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

/** @internal */
final class ColorPalette
{
    private const array COLORS = ['gray', 'green', 'red', 'yellow', 'blue', 'indigo', 'purple', 'pink'];

    public static function normalize(mixed $color): string
    {
        return \is_string($color) && \in_array($color, self::COLORS, true) ? $color : 'gray';
    }
}
