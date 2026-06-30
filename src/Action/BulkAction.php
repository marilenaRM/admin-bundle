<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;

final class BulkAction implements BulkActionInterface, LifecycleActionInterface
{
    use ConditionalActionTrait;
    use LifecycleActionTrait;

    private string $label = '';
    private string $icon = 'check';
    private ?string $requiredRole = null;
    private \Closure $handler;

    private function __construct(private readonly string $name, ?callable $handler)
    {
        $this->handler = null !== $handler ? $handler(...) : static function (): void {};
    }

    public static function make(string $name, ?callable $handler = null): static
    {
        return new static($name, $handler);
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

    public function requireRole(string $role): static
    {
        $this->requiredRole = $role;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function getLabel(): string { return $this->label; }
    public function getIcon(): string { return $this->icon; }
    public function getRequiredRole(): ?string { return $this->requiredRole; }

    public function handle(callable $handler): static
    {
        $this->handler = $handler(...);

        return $this;
    }

    public function execute(array $ids, DataProviderInterface $dataProvider, AbstractResource $resource): void
    {
        $this->executeWithLifecycle(
            fn () => ($this->handler)($ids, $dataProvider),
            $ids,
            $dataProvider,
            $resource,
        );
    }
}
