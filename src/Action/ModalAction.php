<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;

final class ModalAction implements ConditionalActionInterface, LifecycleActionInterface
{
    use ConditionalActionTrait;
    use LifecycleActionTrait;

    private string $label = '';
    private string $icon = 'bolt';
    private ?string $requiredRole = null;
    private bool $skipRecordPermissionCheck = false;
    /** @var FieldInterface[] */
    private array $fields = [];
    private \Closure $handler;

    private function __construct(private readonly string $name)
    {
        $this->handler = static function (): void {};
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

    /** @param FieldInterface[] $fields */
    public function form(array $fields): static
    {
        $this->fields = $fields;

        return $this;
    }

    public function action(callable $handler): static
    {
        return $this->handle($handler);
    }

    public function handle(callable $handler): static
    {
        $this->handler = $handler(...);

        return $this;
    }

    public function requireRole(string $role): static
    {
        $this->requiredRole = $role;

        return $this;
    }

    public function skipRecordPermissionCheck(): static
    {
        $this->skipRecordPermissionCheck = true;

        return $this;
    }

    public function checksRecordPermission(): bool
    {
        return !$this->skipRecordPermissionCheck;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getRequiredRole(): ?string
    {
        return $this->requiredRole;
    }

    /** @return FieldInterface[] */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function execute(object $record, array $data, EntityManagerInterface $em): void
    {
        $this->executeWithLifecycle(
            fn () => ($this->handler)($record, $data, $em),
            $record,
            $data,
            $em,
        );
    }
}
