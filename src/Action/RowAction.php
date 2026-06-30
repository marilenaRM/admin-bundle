<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class RowAction implements BadgeCapableInterface, ConditionalActionInterface, ShortcutCapableInterface, TooltipActionInterface
{
    use BadgeCapableTrait;
    use ConditionalActionTrait;
    use ShortcutCapableTrait;
    use TooltipActionTrait;

    private string $label = '';
    private string $icon = 'arrow-right';
    private string|object|null $requiredRole = null;
    private string $routeName = '';
    private \Closure $routeParams;

    private function __construct(private readonly string $name)
    {
        $this->routeParams = fn(object $entity): array => [];
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = $icon;
        return $this;
    }

    public function requireRole(string|object $role): static
    {
        $this->requiredRole = $role;
        return $this;
    }

    public function setRoute(string $routeName, callable $paramsGenerator): static
    {
        $this->routeName = $routeName;
        $this->routeParams = $paramsGenerator(...);
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function getLabel(): string { return $this->label; }
    public function getIcon(): string { return $this->icon; }
    public function getRequiredRole(): string|object|null { return $this->requiredRole; }

    public function generateUrl(object $entity, UrlGeneratorInterface $generator): string
    {
        if ($this->routeName === '') {
            throw new \LogicException(sprintf('RowAction "%s" has no route configured. Call ->setRoute() before use.', $this->name));
        }
        return $generator->generate($this->routeName, ($this->routeParams)($entity));
    }
}
