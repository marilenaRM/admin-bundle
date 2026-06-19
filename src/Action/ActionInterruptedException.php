<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

use Symfony\Contracts\Translation\TranslatableInterface;

final class ActionInterruptedException extends \RuntimeException
{
    public function __construct(private readonly string|TranslatableInterface $reason)
    {
        parent::__construct(is_string($reason) ? $reason : 'Action interrupted.');
    }

    public function getReason(): string|TranslatableInterface
    {
        return $this->reason;
    }
}
