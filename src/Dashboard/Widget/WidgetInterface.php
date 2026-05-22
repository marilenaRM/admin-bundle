<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Dashboard\Widget;

interface WidgetInterface
{
    public function getType(): string;

    public function getLabel(): string;
}
