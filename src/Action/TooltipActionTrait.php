<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

trait TooltipActionTrait
{
    private ?string $tooltip = null;

    public function withTooltip(string $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    public function getTooltip(): ?string
    {
        return $this->tooltip;
    }
}
