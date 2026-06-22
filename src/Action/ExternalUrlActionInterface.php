<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface ExternalUrlActionInterface
{
    public function getUrl(): string;

    public function getTarget(): string;
}
