<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Navigation;

final class NavigationSeparator implements NavigationItemInterface
{
    private function __construct() {}

    public static function make(): self
    {
        return new self();
    }
}
