<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

abstract class AbstractAction implements ActionInterface, BadgeCapableInterface, ConditionalActionInterface, ShortcutCapableInterface, TooltipActionInterface, PlaceableActionInterface, ColorableActionInterface
{
    use BadgeCapableTrait;
    use ConditionalActionTrait;
    use ShortcutCapableTrait;
    use TooltipActionTrait;

    private const array ALLOWED_COLORS = ['default', 'primary', 'danger', 'success', 'warning'];

    /** @var string|\Symfony\Component\ExpressionLanguage\Expression|null */
    private string|object|null $requiredRole = null;
    private ActionPlacement $placement = ActionPlacement::List;
    private string $color = 'default';

    final public function __construct() {}

    public static function make(): static
    {
        return new static();
    }

    /**
     * @param string|\Symfony\Component\ExpressionLanguage\Expression $role
     */
    public function requireRole(string|object $role): static
    {
        $this->requiredRole = $role;
        return $this;
    }

    /**
     * @return string|\Symfony\Component\ExpressionLanguage\Expression|null
     */
    public function getRequiredRole(): string|object|null
    {
        return $this->requiredRole;
    }

    public function withPlacement(ActionPlacement $placement): static
    {
        $this->placement = $placement;
        return $this;
    }

    public function getPlacement(): ActionPlacement
    {
        return $this->placement;
    }

    public function withColor(string $color): static
    {
        if (!in_array($color, self::ALLOWED_COLORS, strict: true)) {
            throw new \InvalidArgumentException(sprintf('Invalid color "%s". Allowed values: %s.', $color, implode(', ', self::ALLOWED_COLORS)));
        }
        $this->color = $color;
        return $this;
    }

    public function getColor(): string
    {
        return $this->color;
    }
}
