<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface PlaceableActionInterface
{
    public function withPlacement(ActionPlacement $placement): static;
    public function getPlacement(): ActionPlacement;
}
