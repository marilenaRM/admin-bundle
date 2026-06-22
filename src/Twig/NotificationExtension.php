<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Twig;

use Sensiolabs\LumineAdminBundle\Notification\NotificationInterface;
use Sensiolabs\LumineAdminBundle\Notification\NotificationService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('lumine_notifications', [$this, 'getNotifications']),
            new TwigFunction('lumine_notifications_unread_count', [$this, 'getUnreadCount']),
        ];
    }

    /** @return list<NotificationInterface> */
    public function getNotifications(): array
    {
        return $this->notificationService->findAll();
    }

    public function getUnreadCount(): int
    {
        return $this->notificationService->countUnread();
    }
}
