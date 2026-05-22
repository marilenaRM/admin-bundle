<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface ActionInterface
{
    public function getName(): string;
    public function getLabel(): string;
    public function getIcon(): string;
    public function getRequiredRole(): ?string;
}
