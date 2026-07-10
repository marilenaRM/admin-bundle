<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

final class PieChart extends AbstractChartWidget
{
    public static function make(string $label): self
    {
        return new self($label);
    }

    public function withData(array|\Closure $data): self
    {
        $this->setData($data);

        return $this;
    }

    public function withColors(array $colors): self
    {
        $this->setColors($colors);

        return $this;
    }

    public function getType(): string
    {
        return 'pie_chart';
    }

    public function getTemplate(): string
    {
        return '@LumineAdmin/components/widgets/pie_chart.html.twig';
    }
}
