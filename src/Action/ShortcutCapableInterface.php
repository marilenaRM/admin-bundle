<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface ShortcutCapableInterface
{
    public function withShortcut(string $shortcut): static;

    public function getShortcut(): ?string;
}
