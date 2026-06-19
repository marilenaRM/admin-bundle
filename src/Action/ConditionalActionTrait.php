<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

trait ConditionalActionTrait
{
    private ?\Closure $visibleCondition = null;
    private ?\Closure $disabledCondition = null;
    private bool $confirmationRequired = false;

    public function visibleWhen(callable $condition): static
    {
        $this->visibleCondition = $condition(...);

        return $this;
    }

    public function disabledWhen(callable $condition): static
    {
        $this->disabledCondition = $condition(...);

        return $this;
    }

    public function requiresConfirmation(bool $required = true): static
    {
        $this->confirmationRequired = $required;

        return $this;
    }

    public function isVisible(mixed $subject = null): bool
    {
        return null === $this->visibleCondition || (bool) ($this->visibleCondition)($subject);
    }

    public function isDisabled(mixed $subject = null): bool
    {
        return null !== $this->disabledCondition && (bool) ($this->disabledCondition)($subject);
    }

    public function requiresConfirmationPrompt(): bool
    {
        return $this->confirmationRequired;
    }
}
