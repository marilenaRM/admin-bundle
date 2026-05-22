<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

interface ChartWidgetInterface extends WidgetInterface
{
    public function getLabels(): array;

    public function getValues(): array;

    public function getColors(): array;
}
