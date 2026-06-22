<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface LabelableActionInterface
{
    public function withLabel(string $label): static;
    public function withIcon(string $icon): static;
}
