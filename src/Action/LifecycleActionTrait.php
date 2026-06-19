<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Symfony\Contracts\Translation\TranslatableInterface;

trait LifecycleActionTrait
{
    private ?\Closure $validator = null;
    private ?\Closure $beforeHook = null;
    private ?\Closure $afterHook = null;

    public function validateUsing(callable $validator): static
    {
        $this->validator = $validator(...);

        return $this;
    }

    public function before(callable $hook): static
    {
        $this->beforeHook = $hook(...);

        return $this;
    }

    public function after(callable $hook): static
    {
        $this->afterHook = $hook(...);

        return $this;
    }

    private function executeWithLifecycle(callable $handler, mixed ...$arguments): void
    {
        if (null !== $this->validator) {
            $reason = ($this->validator)(...$arguments);
            if (null !== $reason) {
                if (!is_string($reason) && !$reason instanceof TranslatableInterface) {
                    throw new \UnexpectedValueException(sprintf(
                        'Action validator must return null, a string or an instance of "%s", "%s" returned.',
                        TranslatableInterface::class,
                        get_debug_type($reason),
                    ));
                }

                throw new ActionInterruptedException($reason);
            }
        }

        if (null !== $this->beforeHook) {
            ($this->beforeHook)(...$arguments);
        }

        $handler();

        if (null !== $this->afterHook) {
            ($this->afterHook)(...$arguments);
        }
    }
}
