<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Functional;

use Psr\EventDispatcher\StoppableEventInterface;
use Sensiolabs\LumineAdminBundle\Event\AfterCreate;
use Sensiolabs\LumineAdminBundle\Event\AfterDelete;
use Sensiolabs\LumineAdminBundle\Event\AfterUpdate;
use Sensiolabs\LumineAdminBundle\Event\BeforeCreate;
use Sensiolabs\LumineAdminBundle\Event\BeforeDelete;
use Sensiolabs\LumineAdminBundle\Event\BeforeUpdate;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class TestCrudEventListener implements EventSubscriberInterface
{
    public bool $called = false;
    public bool $shouldStop = false;

    public static function getSubscribedEvents(): array
    {
        return [
            BeforeCreate::class => 'onEvent',
            AfterCreate::class => 'onEvent',
            BeforeUpdate::class => 'onEvent',
            AfterUpdate::class => 'onEvent',
            BeforeDelete::class => 'onEvent',
            AfterDelete::class => 'onEvent',
        ];
    }

    public function onEvent(object $event): void
    {
        $this->called = true;
        if ($this->shouldStop && $event instanceof StoppableEventInterface) {
            $event->stopPropagation();
        }
    }

    public function reset(): void
    {
        $this->called = false;
        $this->shouldStop = false;
    }
}
