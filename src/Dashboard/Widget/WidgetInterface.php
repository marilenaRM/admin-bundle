<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

interface WidgetInterface
{
    public function getType(): string;

    public function getLabel(): string;

    public function getTemplate(): string;
}
