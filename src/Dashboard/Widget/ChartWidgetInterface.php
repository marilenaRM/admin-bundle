<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Dashboard\Widget;

interface ChartWidgetInterface extends WidgetInterface
{
    public function getLabels(): array;

    public function getValues(): array;

    public function getColors(): array;
}
