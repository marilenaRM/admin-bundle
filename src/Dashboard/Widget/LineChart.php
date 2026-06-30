<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Dashboard\Widget;

final class LineChart extends AbstractChartWidget
{
    public static function make(string $label): self
    {
        return new self($label);
    }

    /**
     * @deprecated since LumineAdminBundle 1.x, use make() instead.
     */
    public static function new(string $label): self
    {
        trigger_error(sprintf('Calling %s::new() is deprecated, use %s::make() instead.', self::class, self::class), \E_USER_DEPRECATED);

        return self::make($label);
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
        return 'line_chart';
    }

    public function getTemplate(): string
    {
        return '@LumineAdmin/components/widgets/line_chart.html.twig';
    }
}
