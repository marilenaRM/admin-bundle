<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;

final class ModalAction implements BadgeCapableInterface, ConditionalActionInterface, LifecycleActionInterface, ShortcutCapableInterface, TooltipActionInterface
{
    use BadgeCapableTrait;
    use ConditionalActionTrait;
    use LifecycleActionTrait;
    use ShortcutCapableTrait;
    use TooltipActionTrait;

    private string $label = '';
    private string $icon = 'bolt';
    /** @var string|\Symfony\Component\ExpressionLanguage\Expression|null */
    private string|object|null $requiredRole = null;
    private bool $skipRecordPermissionCheck = false;
    /** @var FieldInterface[] */
    private array $fields = [];
    private \Closure $handler;
    private bool $slideOver = false;
    private string $modalIcon = '';
    private string $modalColor = '';
    private string $modalHeading = '';
    private string $modalDescription = '';
    /** @var array<string, ModalSecondaryAction> */
    private array $secondaryActions = [];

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

    /**
     * @param string|\Symfony\Component\ExpressionLanguage\Expression $role
     */
    public function requireRole(string|object $role): static
    {
        $this->requiredRole = $role;

        return $this;
    }

    public function skipRecordPermissionCheck(): static
    {
        $this->skipRecordPermissionCheck = true;

        return $this;
    }

    public function slideOver(): static
    {
        $this->slideOver = true;

        return $this;
    }

    public function setModalIcon(string $icon): static
    {
        $this->modalIcon = $icon;

        return $this;
    }

    public function setModalColor(string $color): static
    {
        $this->modalColor = $color;

        return $this;
    }

    public function setModalHeading(string $heading): static
    {
        $this->modalHeading = $heading;

        return $this;
    }

    public function setModalDescription(string $description): static
    {
        $this->modalDescription = $description;

        return $this;
    }

    public function addSecondaryAction(ModalSecondaryAction $action): static
    {
        $this->secondaryActions[$action->getName()] = $action;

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

    /**
     * @return string|\Symfony\Component\ExpressionLanguage\Expression|null
     */
    public function getRequiredRole(): string|object|null
    {
        return $this->requiredRole;
    }

    /** @return FieldInterface[] */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function isSlideOver(): bool
    {
        return $this->slideOver;
    }

    public function getModalIcon(): string
    {
        return $this->modalIcon;
    }

    public function getModalColor(): string
    {
        return $this->modalColor;
    }

    public function getModalHeading(): string
    {
        return $this->modalHeading;
    }

    public function getModalDescription(): string
    {
        return $this->modalDescription;
    }

    /** @return array<string, ModalSecondaryAction> */
    public function getSecondaryActions(): array
    {
        return $this->secondaryActions;
    }

    public function execute(object $record, array $data, DataProviderInterface $dataProvider, string $secondaryActionName = ''): void
    {
        if ($secondaryActionName !== '' && isset($this->secondaryActions[$secondaryActionName])) {
            $this->secondaryActions[$secondaryActionName]->execute($record, $data, $dataProvider);

            return;
        }

        $this->executeWithLifecycle(
            fn () => ($this->handler)($record, $data, $dataProvider),
            $record,
            $data,
            $dataProvider,
        );
    }
}
