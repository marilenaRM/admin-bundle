<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface TooltipActionInterface
{
    public function withTooltip(string $tooltip): static;
    public function getTooltip(): ?string;
}
