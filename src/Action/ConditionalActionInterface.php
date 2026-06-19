<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

interface ConditionalActionInterface
{
    public function visibleWhen(callable $condition): static;

    public function disabledWhen(callable $condition): static;

    public function requiresConfirmation(bool $required = true): static;

    public function isVisible(mixed $subject = null): bool;

    public function isDisabled(mixed $subject = null): bool;

    public function requiresConfirmationPrompt(): bool;
}
