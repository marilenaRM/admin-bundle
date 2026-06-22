<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

abstract class AbstractAction implements ActionInterface, BadgeCapableInterface, ConditionalActionInterface, ShortcutCapableInterface, TooltipActionInterface
{
    use BadgeCapableTrait;
    use ConditionalActionTrait;
    use ShortcutCapableTrait;
    use TooltipActionTrait;

    private ?string $requiredRole = null;

    final public function __construct() {}

    public static function make(): static
    {
        return new static();
    }

    public function requireRole(string $role): static
    {
        $this->requiredRole = $role;
        return $this;
    }

    public function getRequiredRole(): ?string
    {
        return $this->requiredRole;
    }
}
